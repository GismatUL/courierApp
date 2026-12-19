<?php

namespace Tests\Feature\Clients;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Livewire\ClientAccounts;
use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ClientAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_needs_the_read_permission(): void
    {
        $this->get('/admin/client-accounts')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get('/admin/client-accounts')->assertForbidden();

        $this->actingAs(User::factory()->withPermissions(['client_account_read'])->create());
        $this->get('/admin/client-accounts')->assertOk();
    }

    public function test_staff_filter_and_deactivate_accounts(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read', 'client_account_update'])->create());
        $alma = ClientAccount::create(['phone' => '+994501234567', 'name' => 'ALMA market', 'type' => 'business']);
        ClientAccount::create(['phone' => '+994551112233', 'name' => 'Rəşad Əliyev']);

        Livewire::test(ClientAccounts::class)
            ->set('type', 'business')
            ->assertSee('ALMA market')->assertDontSee('Rəşad Əliyev')
            ->call('toggleStatus', $alma->id);

        $this->assertFalse($alma->fresh()->status);
    }

    public function test_deactivating_needs_the_update_permission(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read'])->create());
        $account = ClientAccount::create(['phone' => '+994501234567']);

        Livewire::test(ClientAccounts::class)->call('toggleStatus', $account->id)->assertForbidden();
        $this->assertTrue($account->fresh()->status);
    }

    public function test_staff_create_an_account_with_a_password(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read', 'client_account_create'])->create());

        Livewire::test(ClientAccounts::class)
            ->call('openCreate')
            ->set('newType', 'business')
            ->set('newName', 'ALMA market')
            ->set('newPhone', '050 123 45 67')
            ->set('newEmail', 'alma@example.com')
            ->set('newPassword', 'secret123')
            ->set('newPassword_confirmation', 'secret123')
            ->call('createAccount')
            ->assertHasNoErrors()
            ->assertSet('showCreate', false)
            ->assertSee('ALMA market');

        $account = ClientAccount::where('phone', '+994501234567')->firstOrFail();
        $this->assertSame('business', $account->type->value);
        $this->assertSame('alma@example.com', $account->email);
        $this->assertTrue($account->status);
        $this->assertTrue(Hash::check('secret123', $account->password));
    }

    public function test_an_account_without_a_password_signs_in_by_sms(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read', 'client_account_create'])->create());

        Livewire::test(ClientAccounts::class)
            ->set('newName', 'Rəşad Əliyev')
            ->set('newPhone', '+994 55 111 22 33')
            ->call('createAccount')
            ->assertHasNoErrors();

        $account = ClientAccount::where('phone', '+994551112233')->firstOrFail();
        $this->assertSame('individual', $account->type->value);
        $this->assertNull($account->email);
        $this->assertFalse($account->hasPassword());
    }

    public function test_create_validates_the_input(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read', 'client_account_create'])->create());
        ClientAccount::create(['phone' => '+994501234567', 'email' => 'taken@example.com']);

        Livewire::test(ClientAccounts::class)
            ->set('newType', 'vip')
            ->set('newPhone', 'abc')
            ->set('newEmail', 'not-an-email')
            ->set('newPassword', 'short')
            ->call('createAccount')
            ->assertHasErrors(['newType', 'newName', 'newPhone', 'newEmail', 'newPassword']);

        Livewire::test(ClientAccounts::class)
            ->set('newName', 'Dublikat')
            ->set('newPhone', '0501234567')
            ->set('newEmail', 'taken@example.com')
            ->set('newPassword', 'secret123')
            ->set('newPassword_confirmation', 'different1')
            ->call('createAccount')
            ->assertHasErrors(['newPhone' => 'unique', 'newEmail' => 'unique', 'newPassword' => 'confirmed']);

        $this->assertSame(1, ClientAccount::count());
    }

    public function test_creating_needs_the_create_permission(): void
    {
        $this->actingAs(User::factory()->withPermissions(['client_account_read', 'client_account_update'])->create());

        Livewire::test(ClientAccounts::class)
            ->assertDontSee('Yeni müştəri hesabı')
            ->call('openCreate')->assertForbidden();

        Livewire::test(ClientAccounts::class)
            ->set('newName', 'X')->set('newPhone', '+994501234567')
            ->call('createAccount')->assertForbidden();

        $this->assertSame(0, ClientAccount::count());
    }
}
