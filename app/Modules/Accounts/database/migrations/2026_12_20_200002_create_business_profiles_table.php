<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #4: a food business user's profile. One per user, deleted with the user.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        // Make a new table called business_profiles.
        Schema::create('business_profiles', function (Blueprint $table) {
            // A number that identifies each row (1, 2, 3...).
            $table->id();
            // Which user this business profile belongs to.
            // "unique" means each user can only have one.
            // "cascadeOnDelete" means it's deleted automatically when the user deletes their account.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // The name of the business.
            $table->string('business_name');
            // Declared by the business. We don't check it against the council register.
            $table->string('food_business_registration_number')->nullable();
            // Two columns that record when the row was made and last changed.
            $table->timestamps();
        });
    }

    // This part runs if I ever need to undo the change.
    // It removes the whole table.
    public function down(): void
    {
        Schema::dropIfExists('business_profiles');
    }
};
