<?php

namespace Tests\Feature\Website;

use App\Modules\Access\Models\User;
use App\Modules\Pricing\Models\PricingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SiteGuideTest extends TestCase
{
    use RefreshDatabase;

    public static function readers(): array
    {
        return [['website_content_read'], ['pricing_read'], ['promo_code_read'], ['website_order_read']];
    }

    #[DataProvider('readers')]
    public function test_anyone_working_on_the_website_can_open_the_guide(string $permission): void
    {
        $this->actingAs(User::factory()->withPermissions([$permission])->create());

        $this->get('/admin/website/guide')->assertOk()->assertSee('Qiymət necə hesablanır')->assertSee('Təlimat');
    }

    public function test_others_cannot(): void
    {
        $this->get('/admin/website/guide')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->withPermissions(['hub_read'])->create());
        $this->get('/admin/website/guide')->assertForbidden();
    }

    public function test_it_shows_the_zone_tariffs_and_order_rules_as_entered(): void
    {
        $zone = PricingZone::create(['name' => 'Bakı mərkəz', 'level' => 10]);
        $zone->tariffs()->create([
            'vehicle' => 'car', 'base' => 5, 'included_km' => 3, 'per_km' => 0.7,
            'per_stop' => 2, 'per_wait_min' => 0.15, 'per_kg' => 0.1, 'free_kg' => 10, 'max_kg' => 150,
        ]);
        PricingZone::create(['name' => 'Köhnə zona', 'level' => 5, 'status' => false]);

        $this->actingAs(User::factory()->superAdmin()->create());

        $this->get('/admin/website/guide')->assertOk()
            ->assertSee('Bakı mərkəz')
            ->assertSee('5,00 / 3 / 0,70 · 150 kq')
            ->assertSee('Köhnə zona')
            ->assertSee('(passiv)')
            ->assertSee('Yol əmsalı');
    }
}
