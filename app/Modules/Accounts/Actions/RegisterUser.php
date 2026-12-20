<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// This file creates a new account when someone signs up.
// It only runs after the sign-up form has been checked (in RegisterRequest).
class RegisterUser
{
    /**
     * Create a new user from validated registration data.
     *
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function handle(array $data): User
    {
        // Make a new account with their name, email and password.
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the "hashed" cast
        ]);

        // Set directly because role is not fillable. The form request only allows individual or food business.
        $user->role = Role::from($data['role']);

        // They ticked the "I am 18 or over" box, so record when they confirmed it.
        $user->age_confirmed_at = now();

        // Save the new account to the database.
        $user->save();

        // Hand the new account back, so they can be logged in.
        return $user;
    }
}
