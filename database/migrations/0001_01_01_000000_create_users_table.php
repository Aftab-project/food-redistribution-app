<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// This file makes the users table and two tables that go with it. It came with Laravel.
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The users table: one row for each account.
        Schema::create('users', function (Blueprint $table) {
            // A number that identifies each user.
            $table->id();
            // Their name, and their email (no two accounts can share one).
            $table->string('name');
            $table->string('email')->unique();
            // When they verified their email. Empty until they do.
            $table->timestamp('email_verified_at')->nullable();
            // Their scrambled password.
            $table->string('password');
            // A code for the "remember me" box on the login page.
            $table->rememberToken();
            // When the account was made and last changed.
            $table->timestamps();
        });

        // Secret codes for "reset my password" links, one per email.
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Who is logged in on which device.
        // It includes their IP address and browser, so I delete these when an account is deleted.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove all three tables if I undo this.
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
