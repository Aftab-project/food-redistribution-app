<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Experiment only (issue #2): the GiST index is in its own migration,
// so it can be rolled back to benchmark the search without it.
return new class extends Migration
{
    // This part adds the index to the location column.
    // The index lets the database skip listings that are far away instead of checking every row.
    public function up(): void
    {
        Schema::table('experiment_listings', function (Blueprint $table) {
            // On PostgreSQL a spatial index is a GiST index.
            $table->spatialIndex('location', 'experiment_listings_location_gist');
        });
    }

    // This part removes the index again, so I can time the search without it.
    public function down(): void
    {
        Schema::table('experiment_listings', function (Blueprint $table) {
            $table->dropSpatialIndex('experiment_listings_location_gist');
        });
    }
};
