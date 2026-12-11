<?php

use App\Modules\Access\Database\Seeders\StaffSeeder;
use App\Modules\Network\Database\Seeders\NetworkSeeder;
use App\Modules\Pricing\Database\Seeders\PricingSeeder;
use App\Modules\Settings\Database\Seeders\CurrencySeeder;
use App\Modules\Website\Database\Seeders\WebsiteSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Deploys only run `migrate`, so the starting content of the seeders never reached production: the admin showed
 * empty cities, FAQ, tariffs, package types, reject reasons and currencies, and every /cities/{slug} page was a 404.
 * The seeders are idempotent (rows are matched by name / code and left as staff edited them), so running them here
 * fills only what is missing. Dated after create_site_texts_table, because WebsiteSeeder also writes the page texts.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tests start from empty tables and seed what they need themselves.
        if (app()->environment('testing')) {
            return;
        }

        foreach ([NetworkSeeder::class, CurrencySeeder::class, StaffSeeder::class, WebsiteSeeder::class, PricingSeeder::class] as $seeder) {
            (new $seeder)->run();
        }
    }

    public function down(): void
    {
        // Content may have been edited in the admin since; nothing is removed.
    }
};
