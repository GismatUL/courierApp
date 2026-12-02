<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Monthly statement of a business account's delivered website orders (for its accounting).
        Schema::create('client_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_account_id')->constrained()->cascadeOnDelete();
            $table->string('number', 30)->unique();
            $table->date('period');                      // first day of the month (Baku time)
            $table->unsignedInteger('orders_count');
            $table->decimal('total', 12, 2);
            $table->jsonb('totals_by_method');           // {"cash": "12.40", "balance": "30.00"}
            $table->timestamp('issued_at');
            $table->timestamps();

            $table->unique(['client_account_id', 'period']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('client_invoice_id')->nullable()->after('promo_code_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('client_invoice_id');
        });
        Schema::dropIfExists('client_invoices');
    }
};
