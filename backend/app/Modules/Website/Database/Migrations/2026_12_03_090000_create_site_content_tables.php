<?php

use App\Modules\Website\Database\Seeders\SiteContentSeeder;
use App\Modules\Website\Support\AzSlug;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Content of the site's secondary pages: industry solutions, legal pages and the city landing pages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solutions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('icon', 30);
            $table->string('title', 120);
            $table->string('short', 120); // subtitle on the cards
            $table->text('lead');
            $table->json('points'); // [{title, text}]
            $table->string('vehicle', 120);
            $table->json('extras'); // [string]
            $table->boolean('for_business')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 40)->unique(); // terms, privacy, consent
            $table->string('title', 150);
            $table->string('lead', 300);
            $table->json('sections'); // [{anchor, title, body}]; body paragraphs split by blank lines
            $table->date('revised_on');
            $table->timestamps();
        });

        Schema::table('cities', function (Blueprint $table) {
            $table->string('slug', 100)->nullable()->after('name');
            // Empty = the default for the city's region (Services\CityPages).
            $table->string('delivery_time', 60)->nullable()->after('position');
            $table->string('delivery_note', 300)->nullable()->after('delivery_time');
            $table->string('vehicles_note', 150)->nullable()->after('delivery_note');
        });

        DB::table('cities')->orderBy('id')->each(fn ($c) => DB::table('cities')->where('id', $c->id)->update(['slug' => AzSlug::make($c->name)]));

        Schema::table('cities', function (Blueprint $table) {
            $table->unique('slug');
        });

        // Deploys only migrate, so the pages the website already shows must exist right away.
        (new SiteContentSeeder)->run();
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'delivery_time', 'delivery_note', 'vehicles_note']);
        });
        Schema::dropIfExists('legal_pages');
        Schema::dropIfExists('solutions');
    }
};
