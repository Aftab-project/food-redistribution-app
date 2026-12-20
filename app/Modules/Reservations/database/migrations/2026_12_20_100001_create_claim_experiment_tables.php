<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Experiment only (issue #3): simple listings and reservations tables
// for comparing the three claim strategies. Not the real app tables.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        // A table of test listings, each with its portion counts.
        Schema::create('experiment_claim_listings', function (Blueprint $table) {
            // A number that identifies each listing.
            $table->id();
            $table->unsignedInteger('initial_portions'); // portions when the test started
            // How many portions are left right now.
            $table->integer('portions_left');
        });

        // A table of test reservations, one row for each successful claim.
        Schema::create('experiment_claim_reservations', function (Blueprint $table) {
            // A number that identifies each reservation.
            $table->id();
            // Which listing was claimed. Reservations are deleted with their listing.
            $table->foreignId('listing_id')->constrained('experiment_claim_listings')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id'); // no foreign key, so the load test can use any number
            // When the claim was made.
            $table->timestamp('created_at')->useCurrent();
        });
    }

    // This part runs if I ever need to undo the change. It removes both tables.
    public function down(): void
    {
        Schema::dropIfExists('experiment_claim_reservations');
        Schema::dropIfExists('experiment_claim_listings');
    }
};
