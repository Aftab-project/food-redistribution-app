<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #6: a table that remembers postcodes I've already looked up on postcodes.io,
// so the same postcode is never looked up twice.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::create('postcode_locations', function (Blueprint $table) {
            // The postcode with no spaces, in capitals, e.g. "SW1A1AA". Each one is saved once.
            $table->string('postcode', 10)->primary();

            // The postcode written the normal way, e.g. "SW1A 1AA", for showing on screen.
            $table->string('display_postcode', 10);

            // Where the postcode is.
            $table->double('latitude');
            $table->double('longitude');

            // When the row was made and last changed.
            $table->timestamps();
        });
    }

    // This part runs if I undo it. It removes the table.
    public function down(): void
    {
        Schema::dropIfExists('postcode_locations');
    }
};
