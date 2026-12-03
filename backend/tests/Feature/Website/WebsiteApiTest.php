<?php

namespace Tests\Feature\Website;

use App\Modules\Website\Database\Seeders\WebsiteSeeder;
use App\Modules\Website\Models\BusinessLead;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\CourierApplication;
use App\Modules\Website\Models\Faq;
use App\Shared\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\FakeSmsGateway;
use Tests\TestCase;

class WebsiteApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(WebsiteSeeder::class);
    }

    private function lead(array $overrides = []): array
    {
        return [
            'name' => 'Aysel Məmmədova',
            'company' => 'Dadlı MMC',
            'phone' => '+994 50 123 45 67',
            'monthly_volume' => '30_300',
            'consent' => true,
            ...$overrides,
        ];
    }

    private function application(array $overrides = []): array
    {
        return [
            'name' => 'Rəşad Əliyev',
            'phone' => '055 765 43 21',
            'city_id' => City::where('name', 'Gəncə')->value('id'),
            'vehicle' => 'moto',
            'adult' => true,
            'consent' => true,
            ...$overrides,
        ];
    }

    public function test_cities_lists_active_places_in_order(): void
    {
        City::where('name', 'Şuşa')->update(['status' => false]);

        $response = $this->getJson('/api/v1/cities')->assertOk();

        $this->assertSame(City::count() - 1, count($response->json('data')));
        $response->assertJsonPath('data.0', ['id' => City::where('name', 'Bakı')->value('id'), 'name' => 'Bakı', 'slug' => 'baki', 'region' => 'Bakı', 'popular' => true]);
        $this->assertNotContains('Şuşa', array_column($response->json('data'), 'name'));
    }

    public function test_faq_lists_active_questions_with_mobile_wording(): void
    {
        Faq::where('position', 2)->update(['status' => false]);

        $this->getJson('/api/v1/faq')
            ->assertOk()
            ->assertJsonCount(7, 'data')
            ->assertJsonPath('data.0.question', 'Necə sifariş verə bilərəm?')
            ->assertJsonPath('data.0.answer_short', 'Ünvanları daxil edin, nəqliyyat seçin və qiyməti hesablayın.')
            ->assertJsonPath('data.1.answer_short', null)
            ->assertJsonPath('data.3.question_short', 'Biznes müqaviləsi mümkündür?');
    }

    public function test_business_lead_is_stored_with_a_normalised_phone(): void
    {
        $this->postJson('/api/v1/business-leads', $this->lead())
            ->assertCreated()
            ->assertExactJson(['data' => ['received' => true]]);

        $lead = BusinessLead::sole();
        $this->assertSame('+994501234567', $lead->phone);
        $this->assertSame('new', $lead->status->value);
        $this->assertSame('30_300', $lead->monthly_volume->value);
    }

    public function test_business_lead_is_validated(): void
    {
        $this->withHeader('Accept-Language', 'az')
            ->postJson('/api/v1/business-leads', $this->lead(['phone' => '12345', 'monthly_volume' => 'lots', 'consent' => false, 'company' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['phone', 'monthly_volume', 'consent', 'company'])
            ->assertJsonPath('errors.phone.0', 'Telefon formatı yanlışdır.')
            ->assertJsonPath('errors.consent.0', 'Şəxsi məlumatların emalına razılıq təsdiqlənməlidir.');

        $this->assertSame(0, BusinessLead::count());
    }

    public function test_courier_application_is_stored(): void
    {
        $this->postJson('/api/v1/courier-applications', $this->application())->assertCreated();

        $application = CourierApplication::sole();
        $this->assertSame('+994557654321', $application->phone);
        $this->assertSame('Gəncə', $application->city->name);
        $this->assertSame('moto', $application->vehicle->value);
    }

    public function test_courier_applicant_confirms_the_phone_by_sms(): void
    {
        $this->app->instance(SmsGateway::class, $sms = new FakeSmsGateway);

        $this->postJson('/api/v1/courier-applications', $this->application())
            ->assertCreated()
            ->assertJsonPath('data.resend_after', 45);
        $code = $sms->codeFor('+994557654321');

        $this->postJson('/api/v1/courier-applications/verify', ['phone' => '+994557654321', 'code' => $code === '000000' ? '111111' : '000000'])
            ->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/courier-applications/verify', ['phone' => '055 765 43 21', 'code' => $code])
            ->assertOk()
            ->assertExactJson(['data' => ['verified' => true]]);

        $this->assertNotNull(CourierApplication::sole()->phone_verified_at);
        // A courier code does not sign anybody in to the website.
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+994557654321', 'code' => $code])->assertUnprocessable();
        $this->assertGuest('client');
    }

    public function test_courier_codes_go_only_to_recent_unconfirmed_applicants(): void
    {
        $this->app->instance(SmsGateway::class, $sms = new FakeSmsGateway);

        $this->postJson('/api/v1/courier-applications/resend', ['phone' => '+994701112233'])->assertStatus(202);
        $this->assertSame(0, $sms->countFor('+994701112233'));

        $this->postJson('/api/v1/courier-applications', $this->application())->assertCreated();
        $this->travel(46)->seconds();
        $this->postJson('/api/v1/courier-applications/resend', ['phone' => '+994557654321'])->assertStatus(202);
        $this->assertSame(2, $sms->countFor('+994557654321'));

        $this->postJson('/api/v1/courier-applications/verify', ['phone' => '+994557654321', 'code' => $sms->codeFor('+994557654321')])->assertOk();
        $this->travel(46)->seconds();
        $this->postJson('/api/v1/courier-applications/resend', ['phone' => '+994557654321'])->assertStatus(202);
        $this->assertSame(2, $sms->countFor('+994557654321'));
    }

    public function test_courier_application_needs_an_active_city_and_both_confirmations(): void
    {
        $inactive = City::where('name', 'Şuşa')->first();
        $inactive->update(['status' => false]);

        $this->postJson('/api/v1/courier-applications', $this->application(['city_id' => $inactive->id, 'vehicle' => 'plane', 'adult' => false]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['city_id', 'vehicle', 'adult']);
    }

    public function test_forms_are_rate_limited_per_address(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/business-leads', $this->lead())->assertCreated();
        }

        $this->postJson('/api/v1/business-leads', $this->lead())
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        $this->assertSame(5, BusinessLead::count());
    }

    public function test_seeder_is_idempotent_and_keeps_edits(): void
    {
        City::where('name', 'Bakı')->update(['is_popular' => false]);
        Faq::orderBy('id')->first()->update(['answer' => 'Dəyişdirilmiş']);

        $this->seed(WebsiteSeeder::class);

        $this->assertSame(1, City::where('name', 'Bakı')->count());
        $this->assertFalse(City::where('name', 'Bakı')->value('is_popular'));
        $this->assertSame(8, Faq::count());
        $this->assertSame('Dəyişdirilmiş', Faq::orderBy('id')->first()->answer);
    }
}
