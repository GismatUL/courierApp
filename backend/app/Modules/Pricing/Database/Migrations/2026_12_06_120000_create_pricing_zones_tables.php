<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Price zones of the website calculator: an area drawn on the map plus one tariff per vehicle class.
 * Not the Network "zones" (hubs, shelves, merchant parcels): these only set on-demand delivery prices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricing_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            // When the stops of one order fall in different zones, the most expensive one prices it (QuoteService); level decides where zones overlap.
            $table->unsignedSmallInteger('level')->default(1);
            $table->string('color', 7)->default('#2563EB');
            $table->text('note')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // MultiPolygon in WGS 84; null until staff draw the zone on the map.
        DB::statement('ALTER TABLE pricing_zones ADD COLUMN area geography(MultiPolygon, 4326)');
        DB::statement('CREATE INDEX pricing_zones_area_gist ON pricing_zones USING GIST (area)');

        Schema::create('zone_vehicle_tariffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pricing_zone_id')->constrained()->cascadeOnDelete();
            $table->string('vehicle', 20);
            $table->decimal('base', 12, 2);
            $table->decimal('included_km', 8, 2)->default(0); // km covered by the base price
            $table->decimal('per_km', 12, 2);
            $table->decimal('per_stop', 12, 2)->default(0);   // each drop-off after the first
            $table->decimal('per_wait_min', 12, 2)->default(0);
            $table->decimal('per_kg', 12, 2)->default(0);     // each kg above free_kg
            $table->decimal('free_kg', 8, 2)->default(5);
            $table->decimal('max_kg', 8, 2);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->unique(['pricing_zone_id', 'vehicle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zone_vehicle_tariffs');
        Schema::dropIfExists('pricing_zones');
    }
};
