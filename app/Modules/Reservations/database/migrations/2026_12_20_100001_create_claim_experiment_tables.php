<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Experiment only (issue #3): simple listings and reservations tables
// for comparing the three claim strategies. Not the real app tables.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiment_claim_listings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('initial_portions'); // portions when the test started
            $table->integer('portions_left');
        });

        Schema::create('experiment_claim_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('listing_id')->constrained('experiment_claim_listings')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id'); // no foreign key, so the load test can use any number
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experiment_claim_reservations');
        Schema::dropIfExists('experiment_claim_listings');
    }
};
