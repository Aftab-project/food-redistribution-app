<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #8: the real reservations table. One row each time someone reserves food.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            // A number that identifies each reservation.
            $table->id();

            // Which listing was reserved. If the listing is deleted, its reservations go too.
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();

            // Who reserved it (the recipient). If they delete their account, these go too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // How many portions they reserved.
            $table->unsignedInteger('portions');

            // pending, confirmed, collected, cancelled, no_show or expired.
            $table->string('status', 20)->default('pending');

            // When the row was made and last changed.
            $table->timestamps();

            // Makes "this person's reservations" and "this listing's reservations" quick to find.
            $table->index(['user_id', 'status']);
            $table->index(['listing_id', 'status']);
        });
    }

    // This part runs if I undo it. It removes the table.
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
