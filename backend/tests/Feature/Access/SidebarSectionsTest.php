<?php

namespace Tests\Feature\Access;

use App\Modules\Access\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The sidebar is split into the new website (Kuryer.net sayt) and the courier CRM; empty sections are hidden. */
class SidebarSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_section_shows_only_when_something_in_it_is_visible(): void
    {
        $this->actingAs(User::factory()->withPermissions(['pricing_read'])->create());

        $this->get('/admin')->assertOk()
            ->assertSee('Kuryer.net sayt')
            ->assertSee('Qiymət zonaları')
            ->assertDontSee('Kuryer CRM');

        $this->actingAs(User::factory()->withPermissions(['pricing_read', 'hub_read'])->create());

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['Kuryer.net sayt', 'Qiymət zonaları', 'Kuryer CRM', 'Filiallar']);
    }
}
