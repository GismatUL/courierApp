<?php

namespace Tests\Feature\Website;

use App\Modules\Access\Models\User;
use App\Modules\Website\Database\Seeders\WebsiteSeeder;
use App\Modules\Website\Livewire\Cities;
use App\Modules\Website\Livewire\LegalPages;
use App\Modules\Website\Livewire\SiteContactsPage;
use App\Modules\Website\Livewire\Solutions;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\LegalPage;
use App\Modules\Website\Models\Solution;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SiteContentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WebsiteSeeder::class);
    }

    public static function pages(): array
    {
        return [['/admin/website/solutions'], ['/admin/website/legal'], ['/admin/website/contacts']];
    }

    #[DataProvider('pages')]
    public function test_pages_need_the_content_read_permission(string $url): void
    {
        $this->get($url)->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get($url)->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['website_content_read'])->create());
        $this->get($url)->assertOk();
    }

    public function test_solution_crud_parses_points_and_extras(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Solutions::class)
            ->call('create')
            ->set('form.title', 'Kitab mağazaları')
            ->set('form.slug', 'kitab-magazalari')
            ->set('form.short', 'Səliqəli qablaşdırma')
            ->set('form.lead', 'Kitabları həmin gün çatdırırıq.')
            ->set('form.points', "Sürət | Həmin gün\n\nQablaşdırma | Kitab əzilmir ")
            ->set('form.vehicle', 'Moto')
            ->set('form.extras', "Alıcıya SMS\n\n Qapıdan qapıya ")
            ->call('save')
            ->assertHasNoErrors();

        $s = Solution::where('slug', 'kitab-magazalari')->sole();
        $this->assertSame([['title' => 'Sürət', 'text' => 'Həmin gün'], ['title' => 'Qablaşdırma', 'text' => 'Kitab əzilmir']], $s->points);
        $this->assertSame(['Alıcıya SMS', 'Qapıdan qapıya'], $s->extras);
        $this->assertSame(9, $s->position);
        $this->getJson('/api/v1/solutions/kitab-magazalari')->assertOk();

        Livewire::test(Solutions::class)
            ->call('edit', $s->id)
            ->assertSet('form.points', "Sürət | Həmin gün\nQablaşdırma | Kitab əzilmir")
            ->set('form.points', 'Başlıqsız sətir')
            ->set('form.slug', 'Kitab Mağazaları')
            ->call('save')
            ->assertHasErrors(['form.slug']);

        Livewire::test(Solutions::class)
            ->call('edit', $s->id)
            ->set('form.points', 'Başlıqsız sətir')
            ->call('save')
            ->assertHasErrors(['form.points']);

        Livewire::test(Solutions::class)
            ->call('create')
            ->set('form.slug', 'geyim')
            ->call('save')
            ->assertHasErrors(['form.slug' => 'unique']);

        Livewire::test(Solutions::class)->call('confirmDelete', $s->id)->call('delete');
        $this->assertModelMissing($s);
    }

    public function test_legal_page_sections_are_edited_and_published(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $terms = LegalPage::where('slug', 'terms')->sole();
        $count = count($terms->sections);

        $c = Livewire::test(LegalPages::class)
            ->call('edit', $terms->id)
            ->call('addSection')
            ->set("form.sections.{$count}.anchor", 'feedback')
            ->set("form.sections.{$count}.title", 'Əlaqə')
            ->set("form.sections.{$count}.body", "Bizə {email} ünvanına yazın.\r\n\r\nİkinci abzas.")
            ->set('form.revised_on', '2026-12-03')
            ->call('removeSection', 0)
            ->call('save');
        $c->assertHasNoErrors();

        $this->getJson('/api/v1/legal/terms')
            ->assertJsonPath('data.revised_on', '2026-12-03')
            ->assertJsonCount($count, 'data.sections')
            ->assertJsonPath('data.sections.0.anchor', 'order')
            ->assertJsonPath('data.sections.'.($count - 1).'.paragraphs', ['Bizə info@kuryer.net ünvanına yazın.', 'İkinci abzas.']);

        Livewire::test(LegalPages::class)
            ->call('edit', $terms->id)
            ->set('form.sections.1.anchor', 'order')
            ->call('save')
            ->assertHasErrors(['form.sections.1.anchor']);
    }

    public function test_reading_staff_cannot_change_legal_pages_or_contacts(): void
    {
        $this->actingAs(User::factory()->withPermissions(['website_content_read'])->create());
        $terms = LegalPage::where('slug', 'terms')->sole();

        Livewire::test(LegalPages::class)->call('edit', $terms->id)->assertForbidden();
        Livewire::test(SiteContactsPage::class)->set('values.site_company', 'X')->call('save')->assertForbidden();
    }

    public function test_contacts_page_saves_https_links_only(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(SiteContactsPage::class)
            ->set('values.site_telegram_url', 'http://t.me/kuryer')
            ->call('save')
            ->assertHasErrors(['values.site_telegram_url'])
            ->set('values.site_telegram_url', 'https://t.me/kuryer')
            ->set('values.site_whatsapp_url', '')
            ->set('values.site_hours', '08:00–20:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->getJson('/api/v1/site')
            ->assertJsonPath('data.links.telegram', 'https://t.me/kuryer')
            ->assertJsonPath('data.links.whatsapp', null)
            ->assertJsonPath('data.hours', '08:00–20:00');
    }

    public function test_city_form_saves_page_overrides(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $quba = City::where('name', 'Quba')->sole();

        Livewire::test(Cities::class)
            ->call('edit', $quba->id)
            ->set('form.delivery_time', ' 2–3 saat ')
            ->set('form.vehicles_note', '')
            ->call('save')
            ->assertHasNoErrors();

        $quba->refresh();
        $this->assertSame('2–3 saat', $quba->delivery_time);
        $this->assertNull($quba->vehicles_note);
        $this->getJson('/api/v1/cities/quba')->assertJsonPath('data.delivery_time', '2–3 saat');
    }
}
