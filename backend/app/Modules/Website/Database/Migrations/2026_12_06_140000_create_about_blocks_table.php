<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The "Haqqımızda" page (/about): an ordered list of text, image and YouTube video blocks edited in the admin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('about_blocks', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);                      // text | image | video
            $table->string('title', 150)->nullable();
            $table->text('body')->nullable();                // paragraphs split by blank lines
            $table->string('image_path')->nullable();        // "uploads" disk
            $table->string('youtube_id', 20)->nullable();
            $table->string('layout', 10)->default('full');   // full | left | right (image/video beside the text)
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // Deploys only migrate, so the page has a starting text right away (edited in Sayt › Haqqımızda).
        $now = now();
        DB::table('about_blocks')->insert([
            ['type' => 'text', 'title' => 'Biz kimik', 'position' => 1, 'layout' => 'full', 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                'body' => "Kuryer.net Azərbaycanın hər yerində sənəddən iri yükə qədər hər şeyi çatdıran kuryer xidmətidir.\n\nFərdi müştərilərə və bizneslərə sürətli, şəffaf qiymətli və izlənilə bilən çatdırılma təklif edirik."],
            ['type' => 'text', 'title' => 'Missiyamız', 'position' => 2, 'layout' => 'full', 'status' => true, 'created_at' => $now, 'updated_at' => $now,
                'body' => "Hər bağlamanın vaxtında və diqqətlə çatdırılması. Qiyməti əvvəlcədən görürsünüz, kuryeri xəritədə izləyirsiniz."],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('about_blocks');
    }
};
