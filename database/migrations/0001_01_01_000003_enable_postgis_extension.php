<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Turns on PostGIS so we can store locations as geography points
// and search by distance. It runs before any table that needs it.
return new class extends Migration
{
    // This part runs when I set up the database. It turns PostGIS on, if it isn't already.
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS postgis');
    }

    // This part runs if I undo it. It turns PostGIS off.
    public function down(): void
    {
        DB::statement('DROP EXTENSION IF EXISTS postgis');
    }
};
