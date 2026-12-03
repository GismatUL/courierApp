<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Distances are calculated by PostGIS (PostgisDistance); the database image is postgis/postgis. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
    }

    public function down(): void
    {
        // Kept: other tables may hold geography columns by then.
    }
};
