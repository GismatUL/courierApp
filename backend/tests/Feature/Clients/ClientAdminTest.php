<?php

namespace Tests\Feature\Clients;

use App\Modules\Access\Models\User;
use App\Modules\Clients\Livewire\ClientAccounts;
use App\Modules\Clients\Models\ClientAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
