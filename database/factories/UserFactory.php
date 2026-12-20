<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
// This file makes pretend users for my tests, filled in with made-up details.
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // A made-up name and email.
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            // Their email counts as verified.
            'email_verified_at' => now(),
            // Every pretend user's password is "password". It's only scrambled once, to save time.
            'password' => static::$password ??= Hash::make('password'),
            // A random "remember me" code.
            'remember_token' => Str::random(10),
            // They're an individual unless a test says otherwise, and they've confirmed they're 18+.
            'role' => Role::Individual,
            'age_confirmed_at' => now(),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        // Make a user whose email isn't verified yet.
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Give the user a role, e.g. User::factory()->role(Role::Admin).
     */
    public function role(Role $role): static
    {
        // Make a user with the role the test asks for.
        return $this->state(fn (array $attributes) => [
            'role' => $role,
        ]);
    }
}
