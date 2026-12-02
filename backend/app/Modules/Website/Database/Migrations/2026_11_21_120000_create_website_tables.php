<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Content and inbound forms of the public website (frontend/): cities, FAQ, business leads, courier applications. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('region', 100);
            $table->boolean('is_popular')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 255);
            $table->string('question_short', 120)->nullable(); // shorter wording of the mobile frame
            $table->text('answer');
            $table->text('answer_short')->nullable(); // shorter answer of the mobile frame
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('business_leads', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('company', 150);
            $table->string('phone', 20);
            $table->string('monthly_volume', 20);
            $table->string('status', 20)->default('new');
            $table->text('note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('courier_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('phone', 20);
            $table->foreignId('city_id')->constrained()->restrictOnDelete();
            $table->string('vehicle', 20);
            $table->string('status', 20)->default('new');
            $table->text('note')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_applications');
        Schema::dropIfExists('business_leads');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('cities');
    }
};
