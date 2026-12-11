<?php

use App\Modules\Website\Services\SiteTexts;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editable texts of the website's marketing pages (Sayt məzmunu › Səhifə mətnləri, GET /api/v1/texts). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_texts', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Deploys only migrate: the admin shows the site's current copy right away.
        app(SiteTexts::class)->seedDefaults();
    }

    public function down(): void
    {
        Schema::dropIfExists('site_texts');
    }
};
