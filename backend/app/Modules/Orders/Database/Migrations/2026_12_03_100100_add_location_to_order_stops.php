<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Where each stop is (null when its address could not be located), for distances and, later, courier dispatch. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_stops', function (Blueprint $table) {
            $table->geography('location', 'point', 4326)->nullable();
            $table->spatialIndex('location');
        });
    }

    public function down(): void
    {
        Schema::table('order_stops', function (Blueprint $table) {
            $table->dropSpatialIndex(['location']);
            $table->dropColumn('location');
        });
    }
};
