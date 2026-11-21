<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** On-demand website orders (A → B → …), separate from the spec's warehouse parcels. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_id', 12)->unique();
            $table->foreignId('client_account_id')->constrained()->restrictOnDelete();
            $table->string('vehicle', 20);
            $table->string('mode', 20); // fast | scheduled
            $table->string('status', 20)->default('searching');
            $table->foreignId('delivery_man_id')->nullable()->constrained('delivery_men')->restrictOnDelete();
            $table->decimal('weight', 8, 2);
            $table->string('contents', 200)->nullable();
            $table->decimal('declared_value', 12, 2)->default(0);
            $table->jsonb('extras')->default('{}');
            // Price as quoted when the order was placed; it never changes afterwards.
            $table->decimal('distance_km', 8, 1);
            $table->jsonb('price_lines');
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->foreignId('promo_code_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('payment_method', 20);
            $table->string('idempotency_key', 100)->nullable();
            $table->string('cancel_reason', 500)->nullable();
            $table->string('cancelled_by', 20)->nullable(); // client | staff
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['client_account_id', 'idempotency_key']);
            $table->index(['status', 'created_at']);
            $table->index(['client_account_id', 'id']);
        });

        Schema::create('order_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position');
            $table->string('kind', 10); // pickup | dropoff
            $table->string('address', 500);
            $table->string('time_window', 60)->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->string('entrance', 100)->nullable();
            $table->string('note', 500)->nullable();
            // pickup: the courier pays the sender; drop-off: the courier collects from the recipient
            $table->decimal('cash_amount', 12, 2)->default(0);
            $table->unique(['order_id', 'position']);
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('status', 20);
            $table->string('actor_type', 20); // client | staff | system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->foreignId('delivery_man_id')->nullable()->constrained('delivery_men')->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['order_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('order_stops');
        Schema::dropIfExists('orders');
    }
};
