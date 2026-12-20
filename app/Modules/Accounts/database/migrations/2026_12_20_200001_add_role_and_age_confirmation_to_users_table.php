<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #4: each user has a role, and we save when they confirmed they are 18 or over.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        // Add two new columns to the existing users table.
        Schema::table('users', function (Blueprint $table) {
            // Their role. New users are individuals unless they pick something else.
            // "index" makes it quick to look people up by role.
            $table->string('role')->default('individual')->index();
            // When they ticked the "I am 18 or over" box.
            $table->timestamp('age_confirmed_at')->nullable();
        });
    }

    // This part runs if I ever need to undo the change.
    // It removes the two columns again.
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'age_confirmed_at']);
        });
    }
};
