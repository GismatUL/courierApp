<?php

namespace Tests\Feature\Reports;

use App\Modules\Access\Models\User;
use App\Modules\Reports\Livewire\Guide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_signed_in_user_can_open_the_guide_from_the_menu(): void
    {
        $this->actingAs(User::factory()->withPermissions([])->create());

        $this->get('/admin')->assertOk()->assertSee(route('admin.guide'), false);

        $this->get('/admin/guide')
            ->assertOk()
            ->assertSee('Mündəricat')
            ->assertSeeInOrder(['Haradan başlamalı', 'Sayt sifarişləri', 'Paketlər', 'Tez-tez rast gəlinən problemlər']);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin/guide')->assertRedirect('/admin/login');
    }

    public function test_every_contents_link_points_at_a_heading(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create());
        $html = $this->get('/admin/guide')->assertOk()->getContent();

        $contents = Guide::contents((string) file_get_contents(resource_path(Guide::FILE)));
        $this->assertNotEmpty($contents);

        foreach ($contents as $item) {
            $this->assertStringContainsString('href="#'.$item['id'].'"', $html);
            $this->assertStringContainsString('id="'.$item['id'].'"', $html, "Heading «{$item['title']}» has no matching id.");
        }
    }
}
