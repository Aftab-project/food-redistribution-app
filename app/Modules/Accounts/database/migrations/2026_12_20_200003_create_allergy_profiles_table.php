<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #5: this file makes a new table to hold people's allergy profiles.
// Allergy information can count as health data, so it's kept in its own table
// and only saved when the person has agreed to it.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        // Make a new table called allergy_profiles.
        Schema::create('allergy_profiles', function (Blueprint $table) {
            // A number that identifies each row (1, 2, 3...).
            $table->id();

            // Which user this allergy profile belongs to.
            // "unique" means each user can only have one.
            // "cascadeOnDelete" means it's deleted automatically
            // when the user deletes their account.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            // The allergen groups they ticked, saved as a list, e.g. ["milk", "peanuts"].
            $table->json('allergens');

            // The date and time they ticked the consent box.
            // There's no row at all without consent, so this is never empty.
            $table->timestamp('consented_at');

            // Two columns that record when the row was made and last changed.
            $table->timestamps();
        });
    }

    // This part runs if I ever need to undo the change.
    // It removes the whole table.
    public function down(): void
    {
        Schema::dropIfExists('allergy_profiles');
    }
};
