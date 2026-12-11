<?php

namespace Tests\Feature\Reports;

use App\Modules\Access\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_sees_every_total(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin')
            ->assertOk()
            ->assertSeeInOrder(['Paketlər', 'Gözləyir', 'Kuryerdədir', 'Çatdırılmış', 'Qaytarılan', 'Sayt sifarişləri (aktiv)', 'İstifadəçi']);
    }

    public function test_cards_follow_the_total_permissions(): void
    {
        $this->actingAs(User::factory()->withPermissions(['total_user'])->create());

        $this->get('/admin')->assertOk()->assertSee('İstifadəçi')->assertDontSee('Kuryerdədir');
    }
}
