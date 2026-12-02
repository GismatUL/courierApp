<?php

namespace Tests\Feature\Website;

use App\Modules\Access\Models\User;
use App\Modules\Website\Database\Seeders\WebsiteSeeder;
use App\Modules\Website\Livewire\BusinessLeads;
use App\Modules\Website\Livewire\Cities;
use App\Modules\Website\Livewire\CourierApplications;
use App\Modules\Website\Livewire\Faqs;
use App\Modules\Website\Models\BusinessLead;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\CourierApplication;
use App\Modules\Website\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WebsiteAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WebsiteSeeder::class);
    }

    private function lead(array $overrides = []): BusinessLead
    {
        return BusinessLead::create(['name' => 'Aysel', 'company' => 'Dadlı MMC', 'phone' => '+994501234567', 'monthly_volume' => '30_300', ...$overrides]);
    }

    private function application(array $overrides = []): CourierApplication
    {
        return CourierApplication::create(['name' => 'Rəşad', 'phone' => '+994557654321', 'city_id' => City::where('name', 'Gəncə')->value('id'), 'vehicle' => 'moto', ...$overrides]);
    }

    public static function pages(): array
    {
        return [
            ['/admin/business-leads', 'business_lead_read'],
            ['/admin/courier-applications', 'courier_application_read'],
            ['/admin/website/cities', 'website_content_read'],
            ['/admin/website/faq', 'website_content_read'],
        ];
    }

    #[DataProvider('pages')]
    public function test_pages_need_their_read_permission(string $url, string $permission): void
    {
        $this->get($url)->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get($url)->assertForbidden();

        $this->actingAs(User::factory()->withPermissions([$permission])->create());
        $this->get($url)->assertOk();
    }

    public function test_staff_record_the_outcome_of_a_lead(): void
    {
        $staff = User::factory()->withPermissions(['business_lead_read', 'business_lead_update'])->create();
        $this->actingAs($staff);
        $lead = $this->lead();

        Livewire::test(BusinessLeads::class)
            ->call('edit', $lead->id)
            ->set('form.status', 'contacted')
            ->set('form.note', 'Sabah təklif göndəriləcək')
            ->call('save')
            ->assertHasNoErrors();

        $lead->refresh();
        $this->assertSame('contacted', $lead->status->value);
        $this->assertSame('Sabah təklif göndəriləcək', $lead->note);
        $this->assertSame($staff->id, $lead->handled_by);
    }

    public function test_lead_actions_need_their_permissions(): void
    {
        $this->actingAs(User::factory()->withPermissions(['business_lead_read'])->create());
        $lead = $this->lead();

        Livewire::test(BusinessLeads::class)->call('edit', $lead->id)->assertForbidden();
        Livewire::test(BusinessLeads::class)->call('confirmDelete', $lead->id)->assertForbidden();
        Livewire::test(BusinessLeads::class)->call('create')->assertForbidden();
    }

    public function test_leads_filter_by_status_and_search(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $this->lead(['company' => 'Birinci MMC']);
        $this->lead(['company' => 'İkinci MMC', 'status' => 'rejected']);

        Livewire::test(BusinessLeads::class)
            ->set('status', 'rejected')
            ->assertSee('İkinci MMC')->assertDontSee('Birinci MMC')
            ->call('resetFilters')
            ->set('search', 'birinci')
            ->assertSee('Birinci MMC')->assertDontSee('İkinci MMC');
    }

    public function test_courier_applications_filter_and_update(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $application = $this->application();
        $this->application(['name' => 'Bakılı namizəd', 'city_id' => City::where('name', 'Bakı')->value('id')]);

        Livewire::test(CourierApplications::class)
            ->set('cityId', (string) $application->city_id)
            ->assertSee('Rəşad')->assertDontSee('Bakılı namizəd')
            ->call('edit', $application->id)
            ->set('form.status', 'accepted')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('accepted', $application->fresh()->status->value);
    }

    public function test_city_crud_and_delete_blocker(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Cities::class)
            ->call('create')
            ->set('form.name', 'Bakı')
            ->set('form.region', 'Bakı')
            ->call('save')
            ->assertHasErrors(['form.name' => 'unique'])
            ->set('form.name', 'Pirallahı')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Bakı', City::where('name', 'Pirallahı')->value('region'));

        $this->application();
        $ganja = City::where('name', 'Gəncə')->first();
        Livewire::test(Cities::class)->call('confirmDelete', $ganja->id)->call('delete');
        $this->assertModelExists($ganja);
    }

    public function test_faq_crud_changes_the_public_list(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(Faqs::class)
            ->call('create')
            ->set('form.question', 'Kuryerə bəxşiş verə bilərəmmi?')
            ->set('form.answer', 'Bəli, nağd və ya kartla.')
            ->call('save')
            ->assertHasNoErrors();

        $faq = Faq::where('question', 'Kuryerə bəxşiş verə bilərəmmi?')->sole();
        $this->assertNull($faq->question_short);
        $this->assertSame(9, $faq->position);

        Livewire::test(Faqs::class)->call('confirmDelete', $faq->id)->call('delete');
        $this->assertModelMissing($faq);
        $this->getJson('/api/v1/faq')->assertJsonCount(8, 'data');
    }
}
