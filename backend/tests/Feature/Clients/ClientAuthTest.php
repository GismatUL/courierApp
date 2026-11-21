<?php

namespace Tests\Feature\Clients;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\OtpCode;
use App\Shared\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Support\FakeSmsGateway;
use Tests\TestCase;

class ClientAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '+994501234567';

    private FakeSmsGateway $sms;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(SmsGateway::class, $this->sms = new FakeSmsGateway);
        // Requests from the website's origin are stateful (session cookie), like the real frontend.
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
    }

    private function account(array $overrides = []): ClientAccount
    {
        return ClientAccount::create(['phone' => self::PHONE, 'password' => 'secret-pass-1', 'name' => 'Rəşad', ...$overrides]);
    }

    public function test_password_login_starts_a_client_session(): void
    {
        $account = $this->account();

        $this->postJson('/api/v1/auth/login', ['phone' => '050 123 45 67', 'password' => 'secret-pass-1'])
            ->assertOk()
            ->assertJsonPath('data.id', $account->id)
            ->assertJsonPath('data.phone', self::PHONE)
            ->assertJsonPath('data.has_password', true)
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticatedAs($account, 'client');
        $this->assertGuest('web');
        $this->assertNotNull($account->fresh()->last_login_at);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.name', 'Rəşad');
    }

    public function test_login_failures_share_one_message(): void
    {
        $this->account();
        ClientAccount::create(['phone' => '+994551112233', 'password' => null]);
        ClientAccount::create(['phone' => '+994701112233', 'password' => 'secret-pass-1', 'status' => false]);
        $message = 'Telefon nömrəsi və ya şifrə yanlışdır.';

        foreach ([
            ['+994501234567', 'wrong-pass-1'],   // wrong password
            ['+994509999999', 'secret-pass-1'],  // unknown number
            ['+994551112233', 'anything-1'],     // account without a password (SMS only)
            ['+994701112233', 'secret-pass-1'],  // deactivated
        ] as [$phone, $password]) {
            $this->postJson('/api/v1/auth/login', ['phone' => $phone, 'password' => $password])
                ->assertUnprocessable()
                ->assertJsonPath('errors.phone.0', $message);
        }

        $this->assertGuest('client');
    }

    public function test_password_login_locks_out_with_retry_after(): void
    {
        $this->account();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['phone' => self::PHONE, 'password' => 'wrong-pass-1'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/auth/login', ['phone' => self::PHONE, 'password' => 'secret-pass-1'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        $this->assertGuest('client');
    }

    public function test_sms_sign_in_creates_the_account_on_first_use(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => '+994 50 123 45 67'])
            ->assertStatus(202)
            ->assertJsonPath('data.resend_after', 45);

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $this->sms->codeFor(self::PHONE), 'type' => 'business'])
            ->assertCreated()
            ->assertJsonPath('meta.created', true)
            ->assertJsonPath('data.type', 'business')
            ->assertJsonPath('data.has_password', false);

        $account = ClientAccount::sole();
        $this->assertNotNull($account->phone_verified_at);
        $this->assertAuthenticatedAs($account, 'client');
        $this->assertSame(64, strlen(OtpCode::sole()->code_hash));
        $this->assertNotContains($this->sms->codeFor(self::PHONE), OtpCode::pluck('code_hash')->all());
    }

    public function test_sms_sign_in_reuses_an_existing_account(): void
    {
        $account = $this->account(['type' => 'individual']);
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertStatus(202);

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $this->sms->codeFor(self::PHONE), 'type' => 'business'])
            ->assertOk()
            ->assertJsonPath('meta.created', false)
            ->assertJsonPath('data.id', $account->id)
            ->assertJsonPath('data.type', 'individual');
    }

    public function test_a_code_works_once_and_dies_after_five_wrong_tries(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE]);
        $code = $this->sms->codeFor(self::PHONE);
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $wrong])
                ->assertUnprocessable()
                ->assertJsonPath('errors.code.0', 'Kod yanlışdır və ya vaxtı bitib.');
        }

        // Even the right code is refused now.
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertUnprocessable();
        $this->assertGuest('client');
    }

    public function test_a_used_or_expired_code_is_refused(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE]);
        $code = $this->sms->codeFor(self::PHONE);
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertCreated();
        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $code])->assertUnprocessable();

        $this->travel(46)->seconds();
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertStatus(202);
        $this->travel(6)->minutes();
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $this->sms->codeFor(self::PHONE)])->assertUnprocessable();
    }

    public function test_codes_are_limited_per_number(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertStatus(202);
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
        $this->assertSame(1, $this->sms->countFor(self::PHONE));

        for ($i = 0; $i < 4; $i++) {
            $this->travel(46)->seconds();
            $this->app['cache']->store()->flush(); // the per-address route limiter is not under test here
            $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertStatus(202);
        }

        $this->travel(46)->seconds();
        $this->app['cache']->store()->flush();
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE])->assertTooManyRequests();
        $this->assertSame(5, $this->sms->countFor(self::PHONE));
    }

    public function test_a_new_code_replaces_the_previous_one(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE]);
        $first = $this->sms->codeFor(self::PHONE);
        $this->travel(46)->seconds();
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE]);
        $second = $this->sms->codeFor(self::PHONE);

        if ($first !== $second) {
            $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $first])->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $second])->assertCreated();
    }

    public function test_deactivated_account_cannot_sign_in_by_sms_and_loses_its_session(): void
    {
        $account = $this->account(['status' => false]);
        $this->postJson('/api/v1/auth/otp', ['phone' => self::PHONE]);
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => self::PHONE, 'code' => $this->sms->codeFor(self::PHONE)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->assertGuest('client');

        $account->update(['status' => true]);
        $this->actingAs($account, 'client');
        $account->update(['status' => false]);
        $this->getJson('/api/v1/me')->assertForbidden();
        $this->assertGuest('client');
    }

    public function test_a_password_change_elsewhere_ends_this_session(): void
    {
        $account = $this->account();
        $this->postJson('/api/v1/auth/login', ['phone' => self::PHONE, 'password' => 'secret-pass-1'])->assertOk();
        $this->getJson('/api/v1/me')->assertOk();

        // Changed in another browser; the next request loads the account afresh from the session.
        ClientAccount::find($account->id)->update(['password' => 'changed-pass-2']);
        Auth::forgetGuards();

        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertGuest('client');
    }

    public function test_logout_ends_only_the_client_session(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin, 'web');
        $this->actingAs($this->account(), 'client');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->assertGuest('client');
        $this->assertAuthenticatedAs($admin, 'web');
        Auth::forgetGuards();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_client_session_does_not_open_the_admin_panel(): void
    {
        $this->account();
        $this->postJson('/api/v1/auth/login', ['phone' => self::PHONE, 'password' => 'secret-pass-1'])->assertOk();

        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
