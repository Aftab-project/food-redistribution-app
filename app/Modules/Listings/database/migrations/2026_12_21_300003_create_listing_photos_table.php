<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #21: the table that remembers each listing's photos (up to 3).
// The photo files themselves are kept privately in storage/app/private/listing-photos.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::create('listing_photos', function (Blueprint $table) {
            // A number that identifies each photo.
            $table->id();

            // Which listing it belongs to. If the listing is deleted, its photo rows go too.
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();

            // Where the file is, inside the private storage folder.
            $table->string('path');

            // When the row was made and last changed.
            $table->timestamps();
        });
    }

    // This part runs if I undo it. It removes the table.
    public function down(): void
    {
        Schema::dropIfExists('listing_photos');
    }
};
