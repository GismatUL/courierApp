<?php

namespace Tests\Feature\Website;

use App\Modules\Settings\Services\Settings;
use App\Modules\Website\Database\Seeders\WebsiteSeeder;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\LegalPage;
use App\Modules\Website\Models\Solution;
use App\Modules\Website\Services\SiteContacts;
use App\Modules\Website\Support\AzSlug;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WebsiteSeeder::class);
    }

    public function test_slugs_match_the_websites_links(): void
    {
        $this->assertSame('seki', AzSlug::make('Şəki'));
        $this->assertSame('guller-ve-hediyyeler', AzSlug::make('Güllər və hədiyyələr'));
        $this->assertSame('imisli', AzSlug::make('İmişli'));
        $this->assertSame('baki', City::where('name', 'Bakı')->value('slug'));
    }

    public function test_site_returns_contacts_and_links_with_defaults(): void
    {
        $this->getJson('/api/v1/site')
            ->assertOk()
            ->assertJsonPath('data.phone', '(+994 12) 400 00 00')
            ->assertJsonPath('data.phone_href', 'tel:+994124000000')
            ->assertJsonPath('data.company', '«Kuryer.net» MMC')
            ->assertJsonPath('data.address', SiteContacts::ADDRESS_PLACEHOLDER)
            ->assertJsonPath('data.links.app_store', null)
            ->assertJsonPath('data.links.whatsapp', 'https://wa.me/994124000000');

        app(SiteContacts::class)->save(['site_company' => 'Kuryer Logistika MMC', 'site_app_store_url' => 'https://apps.apple.com/app/id1', 'phone' => 'ignored']);
        app(Settings::class)->set(['address' => 'Bakı, Nizami 1']);

        $this->getJson('/api/v1/site')
            ->assertJsonPath('data.company', 'Kuryer Logistika MMC')
            ->assertJsonPath('data.address', 'Bakı, Nizami 1')
            ->assertJsonPath('data.phone', '(+994 12) 400 00 00')
            ->assertJsonPath('data.links.app_store', 'https://apps.apple.com/app/id1');
    }

    public function test_solutions_list_active_pages_in_order(): void
    {
        Solution::where('slug', 'aptek')->update(['status' => false]);

        $response = $this->getJson('/api/v1/solutions')->assertOk()->assertJsonCount(7, 'data');
        $response->assertJsonPath('data.0.slug', 'onlayn-magazalar')
            ->assertJsonPath('data.0.points.0', ['title' => 'Qapıda ödəniş', 'text' => 'Kuryer alıcıdan nağd pulu alır, məbləğ balansınıza köçürülür.'])
            ->assertJsonPath('data.0.business', true);
        $this->assertNotContains('aptek', array_column($response->json('data'), 'slug'));

        $this->getJson('/api/v1/solutions/geyim')->assertOk()->assertJsonPath('data.title', 'Geyim və ayaqqabı');
        $this->getJson('/api/v1/solutions/aptek')->assertNotFound()->assertJsonMissingPath('exception');
        $this->getJson('/api/v1/solutions/yoxdur')->assertNotFound();
    }

    public function test_legal_pages_fill_company_details_and_split_paragraphs(): void
    {
        app(SiteContacts::class)->save(['site_company' => 'Kuryer Logistika MMC']);

        $response = $this->getJson('/api/v1/legal/terms')->assertOk()
            ->assertJsonPath('data.title', 'İstifadə şərtləri')
            ->assertJsonPath('data.revised_on', '2026-12-02')
            ->assertJsonPath('data.sections.0.anchor', 'general');

        $first = $response->json('data.sections.0.paragraphs');
        $this->assertCount(2, $first);
        $this->assertStringStartsWith('Bu şərtlər Kuryer Logistika MMC («Kuryer.net»)', $first[0]);
        $this->assertDoesNotMatchRegularExpression('/\{[a-z_]+\}/', json_encode($response->json('data'), JSON_UNESCAPED_UNICODE));
        $this->assertContains('compensation', array_column($response->json('data.sections'), 'anchor'));

        $this->getJson('/api/v1/legal/privacy')->assertOk();
        $this->getJson('/api/v1/legal/consent')->assertOk();
        $this->getJson('/api/v1/legal/other')->assertNotFound();
    }

    public function test_city_pages_use_region_defaults_and_admin_overrides(): void
    {
        $this->getJson('/api/v1/cities/baki')->assertOk()
            ->assertJsonPath('data.name', 'Bakı')
            ->assertJsonPath('data.delivery_time', '30–60 dəqiqə')
            ->assertJsonPath('data.neighbours', ['Sumqayıt', 'Xırdalan', 'Abşeron']);

        $this->getJson('/api/v1/cities/sumqayit')->assertOk()
            ->assertJsonPath('data.delivery_time', '1–2 saat')
            ->assertJsonPath('data.neighbours', ['Bakı', 'Xırdalan', 'Abşeron', 'Xızı']);

        City::where('name', 'Şəki')->first()->update(['delivery_time' => '3–4 saat']);
        $this->getJson('/api/v1/cities/seki')->assertOk()
            ->assertJsonPath('data.delivery_time', '3–4 saat')
            ->assertJsonPath('data.delivery_note', 'Bakıdan və Bakıya şəhərlərarası çatdırılma həmin gün, uzaq rayonlara növbəti gün.')
            ->assertJsonPath('data.region', 'Şəki-Zaqatala');

        City::where('name', 'Şuşa')->update(['status' => false]);
        $this->getJson('/api/v1/cities/susa')->assertNotFound();
        $this->getJson('/api/v1/cities/yoxdur')->assertNotFound();
    }

    public function test_a_renamed_city_moves_to_the_new_slug(): void
    {
        City::where('name', 'Xırdalan')->first()->update(['name' => 'Xırdalan şəhəri']);

        $this->getJson('/api/v1/cities/xirdalan')->assertNotFound();
        $this->getJson('/api/v1/cities/xirdalan-seheri')->assertOk();
    }

    public function test_the_migration_creates_the_starting_content(): void
    {
        // RefreshDatabase migrated without seeding first; the seeder in setUp only fills what is missing.
        $this->assertSame(8, Solution::count());
        $this->assertSame(LegalPage::SLUGS, LegalPage::orderBy('id')->pluck('slug')->all());
    }

    public function test_cities_get_a_slug_with_model_events_off(): void
    {
        // DatabaseSeeder runs WithoutModelEvents, so the slug can't depend on a saving event.
        $city = City::withoutEvents(fn () => City::create(['name' => 'Yeni Şəhər', 'region' => 'Bakı']));

        $this->assertSame('yeni-seher', $city->fresh()->slug);
    }

    public function test_seeding_again_keeps_admin_edits(): void
    {
        Solution::where('slug', 'geyim')->update(['title' => 'Moda']);
        LegalPage::where('slug', 'terms')->update(['title' => 'Şərtlər']);

        $this->seed(WebsiteSeeder::class);

        $this->assertSame('Moda', Solution::where('slug', 'geyim')->value('title'));
        $this->assertSame('Şərtlər', LegalPage::where('slug', 'terms')->value('title'));
        $this->assertSame(8, Solution::count());
    }
}
