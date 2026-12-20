<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Experiment only (issue #2): a cut-down listings table for the radius search benchmark.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        // Make a table of test listings.
        Schema::create('experiment_listings', function (Blueprint $table) {
            // A number that identifies each listing.
            $table->id();
            // A point on the earth (longitude, latitude), measured in metres.
            $table->geography('location', subtype: 'point', srid: 4326);
            // When the food runs out, and how many portions there are.
            $table->timestamp('expires_at');
            $table->unsignedInteger('quantity');
        });
    }

    // This part runs if I undo it. It removes the table.
    public function down(): void
    {
        Schema::dropIfExists('experiment_listings');
    }
};
