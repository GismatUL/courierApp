<?php

namespace Tests\Feature\Clients;

use App\Modules\Clients\Models\ClientAccount;
use App\Modules\Clients\Models\ClientAddress;
use App\Modules\Clients\Services\ClientAuth;
use App\Shared\Sms\SmsGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Support\FakeSmsGateway;
use Tests\TestCase;

class ClientAccountTest extends TestCase
{
    use RefreshDatabase;

    private ClientAccount $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeaders(['Origin' => 'http://localhost:3000', 'Accept-Language' => 'az']);
        $this->client = ClientAccount::create(['phone' => '+994501234567', 'password' => 'secret-pass-1']);
    }

    private function address(ClientAccount $owner, string $address = 'Nizami küç. 203, Bakı'): ClientAddress
    {
        return $owner->addresses()->create(['label' => 'Ofis', 'address' => $address]);
    }

    public function test_guests_get_401_on_every_account_endpoint(): void
    {
        foreach ([['get', '/api/v1/me'], ['patch', '/api/v1/me'], ['put', '/api/v1/me/password'], ['put', '/api/v1/me/notifications'],
            ['get', '/api/v1/addresses'], ['post', '/api/v1/addresses'], ['put', '/api/v1/addresses/1'], ['delete', '/api/v1/addresses/1']] as [$method, $url]) {
            $this->json($method, $url)->assertUnauthorized();
        }
    }

    public function test_profile_and_notifications_update(): void
    {
        $this->actingAs($this->client, 'client');

        $this->patchJson('/api/v1/me', ['name' => 'Aysel Quliyeva', 'email' => ' Aysel@Example.AZ '])
            ->assertOk()
            ->assertJsonPath('data.name', 'Aysel Quliyeva')
            ->assertJsonPath('data.email', 'aysel@example.az');

        $this->getJson('/api/v1/me')->assertJsonPath('data.notifications', ['sms' => true, 'email' => true, 'promo' => false]);

        $this->putJson('/api/v1/me/notifications', ['sms' => false, 'email' => true, 'promo' => true, 'admin' => true])
            ->assertOk()
            ->assertJsonPath('data.notifications', ['sms' => false, 'email' => true, 'promo' => true]);
        $this->assertSame(['sms' => false, 'email' => true, 'promo' => true], $this->client->fresh()->notifications);
    }

    public function test_email_must_be_unique_and_phone_cannot_be_changed_here(): void
    {
        ClientAccount::create(['phone' => '+994551112233', 'email' => 'taken@example.az']);
        $this->actingAs($this->client, 'client');

        $this->patchJson('/api/v1/me', ['email' => 'TAKEN@example.az'])->assertJsonValidationErrors('email');
        $this->patchJson('/api/v1/me', ['phone' => '+994709999999', 'status' => false, 'type' => 'business'])->assertOk();

        $fresh = $this->client->fresh();
        $this->assertSame('+994501234567', $fresh->phone);
        $this->assertTrue($fresh->status);
        $this->assertSame('individual', $fresh->type->value);
    }

    public function test_changing_the_password_needs_the_current_one(): void
    {
        $this->actingAs($this->client, 'client');

        $this->putJson('/api/v1/me/password', ['password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])
            ->assertJsonValidationErrors('current_password');
        $this->putJson('/api/v1/me/password', ['current_password' => 'wrong-pass-1', 'password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])
            ->assertJsonPath('errors.current_password.0', 'Cari şifrə yanlışdır.');
        $this->putJson('/api/v1/me/password', ['current_password' => 'secret-pass-1', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertJsonValidationErrors('password');
        $this->putJson('/api/v1/me/password', ['current_password' => 'secret-pass-1', 'password' => str_repeat('ə', 37).'1', 'password_confirmation' => str_repeat('ə', 37).'1'])
            ->assertJsonPath('errors.password.0', 'Şifrə ən çox 72 bayt ola bilər.');

        $this->putJson('/api/v1/me/password', ['current_password' => 'secret-pass-1', 'password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])
            ->assertOk();
        $this->assertTrue(Hash::check('new-pass-22', $this->client->fresh()->password));
    }

    public function test_sms_sign_in_records_the_proof_in_the_session(): void
    {
        $this->app->instance(SmsGateway::class, $sms = new FakeSmsGateway);
        $this->postJson('/api/v1/auth/otp', ['phone' => '+994501234567']);
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+994501234567', 'code' => $sms->codeFor('+994501234567')])->assertOk();
        $this->assertTrue(session()->has(ClientAuth::OTP_SESSION_KEY));
    }

    public function test_the_sms_proof_replaces_the_current_password_once(): void
    {
        $this->actingAs($this->client, 'client')->withSession([ClientAuth::OTP_SESSION_KEY => now()->getTimestamp()]);

        $this->putJson('/api/v1/me/password', ['password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])->assertOk();

        $this->assertTrue(Hash::check('new-pass-22', $this->client->fresh()->password));
        $this->assertFalse(session()->has(ClientAuth::OTP_SESSION_KEY));
    }

    public function test_an_old_sms_proof_does_not_count(): void
    {
        $this->actingAs($this->client, 'client')->withSession([ClientAuth::OTP_SESSION_KEY => now()->subMinutes(16)->getTimestamp()]);

        $this->putJson('/api/v1/me/password', ['password' => 'new-pass-22', 'password_confirmation' => 'new-pass-22'])
            ->assertJsonValidationErrors('current_password');
    }

    public function test_sms_only_account_sets_its_first_password_without_a_current_one(): void
    {
        $sms = ClientAccount::create(['phone' => '+994551112233']);
        $this->actingAs($sms, 'client');

        $this->getJson('/api/v1/me')->assertJsonPath('data.has_password', false);
        $this->putJson('/api/v1/me/password', ['password' => 'first-pass-1', 'password_confirmation' => 'first-pass-1'])
            ->assertOk()
            ->assertJsonPath('data.has_password', true);
    }

    public function test_addresses_crud(): void
    {
        $this->actingAs($this->client, 'client');

        $id = $this->postJson('/api/v1/addresses', ['label' => 'Ev', 'address' => 'Babək pr. 21, Bakı', 'latitude' => 40.39, 'longitude' => 49.87, 'contact_phone' => '055 765 43 21'])
            ->assertCreated()
            ->assertJsonPath('data.contact_phone', '+994557654321')
            ->json('data.id');

        $this->putJson("/api/v1/addresses/{$id}", ['label' => 'Anbar', 'address' => 'Babək pr. 21, Bakı'])
            ->assertOk()
            ->assertJsonPath('data.label', 'Anbar')
            ->assertJsonPath('data.latitude', null);

        $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v1/addresses/{$id}")->assertNoContent();
        $this->assertSame(0, $this->client->addresses()->count());

        $this->postJson('/api/v1/addresses', ['address' => '', 'latitude' => 120])->assertJsonValidationErrors(['address', 'latitude', 'longitude']);
    }

    public function test_address_limit(): void
    {
        $this->actingAs($this->client, 'client');
        for ($i = 0; $i < 50; $i++) {
            $this->address($this->client, "Ünvan {$i}");
        }

        $this->postJson('/api/v1/addresses', ['address' => 'Bir daha'])->assertJsonValidationErrors('address');
    }

    public function test_another_clients_addresses_are_invisible(): void
    {
        $other = ClientAccount::create(['phone' => '+994551112233']);
        $theirs = $this->address($other, 'Gizli ünvan');
        $this->address($this->client);
        $this->actingAs($this->client, 'client');

        $this->getJson('/api/v1/addresses')->assertJsonCount(1, 'data')->assertDontSee('Gizli ünvan');
        $this->putJson("/api/v1/addresses/{$theirs->id}", ['address' => 'Oğurlandı'])->assertNotFound();
        $this->deleteJson("/api/v1/addresses/{$theirs->id}")->assertNotFound();

        $this->assertSame('Gizli ünvan', $theirs->fresh()->address);
    }
}
