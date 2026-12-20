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
    // The command I type in the terminal, and the details I can pass with it.
    protected $signature = 'accounts:create-admin {--name=} {--email=} {--password=}';

    // A short description shown in the list of commands.
    protected $description = 'Create the first admin account';

    // This runs when I type the command.
    public function handle(): int
    {
        // This command is only for the very first admin.
        // If there's already an admin, stop and tell me to use the website instead.
        if (User::where('role', Role::Admin)->exists()) {
            $this->error('An admin already exists. Use the Manage users page to give the admin role.');

            return self::FAILURE;
        }

        // Get the name, email and password.
        // If I didn't type them with the command, ask me for them.
        // The password is typed in hidden, so it doesn't show on screen.
        $data = [
            'name' => $this->option('name') ?? $this->ask('Name'),
            'email' => $this->option('email') ?? $this->ask('Email'),
            'password' => $this->option('password') ?? $this->secret('Password'),
        ];

        // Check the details follow the same rules as the sign-up form.
        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        // If anything is wrong, show each problem and stop.
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        // Make the new account and give it the admin role.
        $user = new User($data);
        $user->role = Role::Admin;

        // I'm creating it myself, so I count the age and email as already confirmed.
        $user->age_confirmed_at = now();
        $user->email_verified_at = now();

        // Save it to the database.
        $user->save();

        // Tell me it worked.
        $this->info("Admin {$user->email} created.");

        return self::SUCCESS;
    }
}
