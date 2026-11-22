<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_accounts', function (Blueprint $table) {
            // Prepaid balance (AZN). Changes only through Clients\Services\Wallet, never below zero.
            $table->decimal('balance', 12, 2)->default(0)->after('merchant_id');
        });

        // Journal of every balance change; balance_after makes the history auditable.
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_account_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);                  // top_up, order, refund, adjustment
            $table->decimal('amount', 12, 2);            // + credit, − debit
            $table->decimal('balance_after', 12, 2);
            $table->nullableMorphs('source');            // the payment, order or staff adjustment behind it
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['client_account_id', 'id']);
            // One movement of a kind per source (a payment credited twice, an order refunded twice, …).
            $table->unique(['type', 'source_type', 'source_id']);
        });

        // Card payments through the PaymentProvider (top-ups and card-paid orders).
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('client_account_id')->constrained()->cascadeOnDelete();
            $table->string('purpose', 20);               // top_up, order
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending');   // pending, succeeded, failed
            $table->string('provider', 30);
            $table->string('provider_ref', 100)->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('wallet_transactions');
        Schema::table('client_accounts', fn (Blueprint $table) => $table->dropColumn('balance'));
    }
};
