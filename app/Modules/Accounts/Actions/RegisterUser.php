<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

class RegisterUser
{
    /**
     * Create a new user from validated registration data.
     *
     * @param  array{name: string, email: string, password: string, role: string}  $data
     */
    public function handle(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'], // hashed by the "hashed" cast
        ]);

        // Set directly because role is not fillable. The form request only allows individual or food business.
        $user->role = Role::from($data['role']);
        $user->age_confirmed_at = now();
        $user->save();

        return $user;
    }
}
