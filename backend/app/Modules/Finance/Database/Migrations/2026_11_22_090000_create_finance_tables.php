<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Spec §8.1–8.4 and §6.5: cash desks, income / expense, the automatic journal and merchant invoices. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                     // admin | user
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('gateway', 10);                  // cash | bank | pos | card
            $table->string('holder_name');
            $table->string('account_no', 50)->nullable();
            $table->string('bank', 60)->nullable();
            $table->string('branch_name', 100)->nullable();
            $table->string('mobile', 20)->nullable();
            $table->string('account_type', 10)->nullable(); // merchant | personal
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->decimal('balance', 14, 2)->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('account_heads', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                     // income | expense
            $table->string('name', 100);
            $table->string('source', 20)->nullable();       // courier | merchant: which party the form asks for
            $table->timestamps();
            $table->unique(['type', 'name']);
        });

        foreach (['incomes', 'expenses'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->foreignId('account_head_id')->constrained()->restrictOnDelete();
                $table->foreignId('account_id')->constrained()->restrictOnDelete();
                $table->string('title')->nullable();
                $table->foreignId('parcel_id')->nullable()->constrained()->nullOnDelete();
                $table->date('date');
                $table->string('receipt')->nullable();
                $table->foreignId('delivery_man_id')->nullable()->constrained('delivery_men')->restrictOnDelete();
                $table->foreignId('merchant_id')->nullable()->constrained()->restrictOnDelete();
                $table->foreignId('hub_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('pay_type', 10)->nullable(); // courier balance channel the money came from
                $table->decimal('amount', 14, 2);
                $table->text('note')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index('date');
            });
        }

        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 10);                     // income | expense
            $table->foreignId('hub_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_man_id')->nullable()->constrained('delivery_men')->nullOnDelete();
            $table->foreignId('merchant_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->date('date');
            $table->string('note')->nullable();
            $table->morphs('source');
            $table->timestamps();
            $table->index(['date', 'type']);
        });

        Schema::create('merchant_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained()->restrictOnDelete();
            $table->string('invoice_no', 30)->unique();
            $table->date('date');
            $table->date('period_to');
            $table->decimal('total', 14, 2);                // our charges: delivery fees + return fees
            $table->decimal('cash_collection', 14, 2);      // what couriers collected for the merchant's parcels
            $table->decimal('payable', 14, 2);              // cash_collection − total; negative = merchant owes us
            $table->string('status', 10)->default('unpaid');
            $table->foreignId('account_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('merchant_invoice_parcel', function (Blueprint $table) {
            $table->foreignId('merchant_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parcel_id')->unique()->constrained()->restrictOnDelete();
            $table->decimal('charge', 14, 2);
            $table->decimal('collected', 14, 2);
        });

        $now = now();
        DB::table('account_heads')->insert(array_map(fn ($row) => $row + ['created_at' => $now, 'updated_at' => $now], [
            ['type' => 'income', 'name' => 'Kuryerdən alındı', 'source' => 'courier'],
            ['type' => 'income', 'name' => 'Partnyordan alındı', 'source' => 'merchant'],
            ['type' => 'income', 'name' => 'Digər gəlir', 'source' => null],
            ['type' => 'expense', 'name' => 'Hesabdan çıxarış', 'source' => null],
            ['type' => 'expense', 'name' => 'Partnyora ödəniş', 'source' => 'merchant'],
        ]));
    }

    public function down(): void
    {
        foreach (['merchant_invoice_parcel', 'merchant_invoices', 'bank_transactions', 'expenses', 'incomes', 'account_heads', 'accounts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
