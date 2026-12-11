<?php

namespace Tests\Feature\Website;

use App\Modules\Network\Models\PackageType;
use App\Modules\Pricing\Models\VehicleTariff;
use App\Modules\Website\Models\City;
use App\Modules\Website\Models\Faq;
use App\Modules\Website\Models\SiteText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The production deploy runs this migration (it is skipped in tests), so it is exercised here directly. */
class SeedStartingContentTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        $this->app['env'] = 'production';

        return require app_path('Modules/Website/Database/Migrations/2026_12_12_110000_seed_starting_content.php');
    }

    public function test_it_fills_the_empty_tables_and_can_run_twice(): void
    {
        SiteText::query()->delete();

        $this->migration()->up();
        $this->migration()->up();

        $this->assertSame(1, City::where('name', 'Bakı')->count());
        $this->assertGreaterThan(0, Faq::count());
        $this->assertSame(4, VehicleTariff::count());
        $this->assertGreaterThan(0, PackageType::count());
        $this->assertGreaterThan(100, SiteText::count());
        $this->getJson('/api/v1/cities/baki')->assertOk();
    }

    public function test_it_runs_before_the_texts_table_exists_on_older_orderings(): void
    {
        \Illuminate\Support\Facades\Schema::drop('site_texts');

        $this->migration()->up();

        $this->assertGreaterThan(0, City::count());
    }
}
