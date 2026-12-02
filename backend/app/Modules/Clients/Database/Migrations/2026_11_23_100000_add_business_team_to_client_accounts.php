<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_accounts', function (Blueprint $table) {
            // A team member acts for this business account (orders, addresses, invoices belong to the business).
            $table->foreignId('business_id')->nullable()->after('type')->constrained('client_accounts')->nullOnDelete();
            $table->string('team_role', 20)->nullable()->after('business_id');
            // The merchant record (spec: merchants) this business account is billed under; set by staff.
            $table->foreignId('merchant_id')->nullable()->after('team_role')->constrained('merchants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('client_accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_id');
            $table->dropColumn('team_role');
            $table->dropConstrainedForeignId('business_id');
        });
    }
};
