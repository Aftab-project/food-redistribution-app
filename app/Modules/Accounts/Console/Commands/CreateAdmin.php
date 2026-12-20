<?php

namespace App\Modules\Accounts\Console\Commands;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Creates the first admin. After that, admins give roles from the "Manage users" page.
 *
 * Usage: php artisan accounts:create-admin
 * (it asks for the name, email and password, or you can pass them as options)
 */
class CreateAdmin extends Command
{
    protected $signature = 'accounts:create-admin {--name=} {--email=} {--password=}';

    protected $description = 'Create the first admin account';

    public function handle(): int
    {
        if (User::where('role', Role::Admin)->exists()) {
            $this->error('An admin already exists. Use the Manage users page to give the admin role.');

            return self::FAILURE;
        }

        $data = [
            'name' => $this->option('name') ?? $this->ask('Name'),
            'email' => $this->option('email') ?? $this->ask('Email'),
            'password' => $this->option('password') ?? $this->secret('Password'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User($data);
        $user->role = Role::Admin;
        $user->age_confirmed_at = now();
        $user->email_verified_at = now();
        $user->save();

        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
