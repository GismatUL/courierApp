<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** On-demand delivery prices of the website: vehicle tariffs, paid extras, promo codes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle', 20)->unique();
            $table->decimal('base', 12, 2);
            $table->decimal('per_km', 12, 2);
            $table->decimal('per_stop', 12, 2);   // each drop-off after the first
            $table->decimal('per_wait_min', 12, 2);
            $table->decimal('per_kg', 12, 2);     // each kg above free_kg
            $table->decimal('free_kg', 8, 2)->default(5);
            $table->decimal('max_kg', 8, 2);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('price_extras', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('label', 100);
            $table->decimal('price', 12, 2); // per order, or per unit for countable extras (loaders)
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique(); // stored upper-case
            $table->string('type', 10);           // percent | fixed
            $table->decimal('value', 12, 2);
            $table->decimal('min_subtotal', 12, 2)->default(0);
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('max_uses_per_client')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // Filled when an order is placed (Orders module, step 5).
        Schema::create('promo_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promo_code_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_account_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->decimal('discount', 12, 2);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['promo_code_id', 'client_account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('promo_redemptions');
        Schema::dropIfExists('promo_codes');
        Schema::dropIfExists('price_extras');
        Schema::dropIfExists('vehicle_tariffs');
    }
};
