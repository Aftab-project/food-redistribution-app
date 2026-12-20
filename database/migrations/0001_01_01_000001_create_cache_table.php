<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// This file makes the tables Laravel uses to remember things for a while (the cache).
// It came with Laravel.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Each saved item: its name, its value, and when it runs out.
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        // Locks, so two things don't do the same job at the same time.
        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove both tables if I undo this.
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};
