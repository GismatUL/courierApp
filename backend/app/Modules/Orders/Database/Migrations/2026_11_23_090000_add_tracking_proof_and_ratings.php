<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('received_by', 100)->nullable()->after('delivered_at');
            $table->string('proof_photo_path')->nullable()->after('received_by');
        });

        Schema::create('order_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('client_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_man_id')->nullable()->constrained('delivery_men')->nullOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['delivery_man_id', 'stars']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_ratings');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['received_by', 'proof_photo_path']);
        });
    }
};
