<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // on_delivery (cash), pending (card not paid yet), paid (balance / card), refunded (cancelled after paying)
            $table->string('payment_status', 20)->default('on_delivery')->after('payment_method');
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn('payment_status'));
    }
};
