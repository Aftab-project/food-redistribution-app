<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #21: an optional short description of each photo, read out by screen readers.
// If it's empty, the listing's title is used instead (see ListingPhoto::altText).
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::table('listing_photos', function (Blueprint $table) {
            $table->string('alt_text', 150)->nullable()->after('path');
        });
    }

    // This part runs if I undo it. It removes the column.
    public function down(): void
    {
        Schema::table('listing_photos', function (Blueprint $table) {
            $table->dropColumn('alt_text');
        });
    }
};
