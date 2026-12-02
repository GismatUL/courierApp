<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Parcel handling flags from the order form: fragile, oversize (whole order) and contactless (per drop-off). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('fragile')->default(false)->after('contents');
            $table->boolean('oversize')->default(false)->after('fragile');
        });

        Schema::table('order_stops', function (Blueprint $table) {
            $table->boolean('contactless')->default(false)->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('order_stops', fn (Blueprint $table) => $table->dropColumn('contactless'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['fragile', 'oversize']));
    }
};
