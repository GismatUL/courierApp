<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The applicant confirms the phone with an SMS code (frame 10 after the courier sign-up). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courier_applications', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('vehicle');
        });
    }

    public function down(): void
    {
        Schema::table('courier_applications', function (Blueprint $table) {
            $table->dropColumn('phone_verified_at');
        });
    }
};
