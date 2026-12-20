<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// Issue #4: registration with a role and the 18+ confirmation.

function registrationData(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sam Donor',
        'email' => 'sam@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'role' => 'individual',
        'age_confirmed' => '1',
    ], $overrides);
}

it('registers an individual and saves when they confirmed they are 18 or over', function () {
    $this->freezeSecond();

    $this->post('/register', registrationData())->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'sam@example.com')->first();
    expect($user->role)->toBe(Role::Individual)
        ->and($user->age_confirmed_at->equalTo(now()))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

it('registers a food business', function () {
    $this->post('/register', registrationData(['role' => 'food_business']));

    expect(User::where('email', 'sam@example.com')->first()->role)->toBe(Role::FoodBusiness);
});

it('fails without the 18+ tick box', function () {
    $this->post('/register', registrationData(['age_confirmed' => null]))
        ->assertSessionHasErrors('age_confirmed');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

it('fails without a role', function () {
    $this->post('/register', registrationData(['role' => null]))->assertSessionHasErrors('role');

    expect(User::count())->toBe(0);
});

it('does not let a new user register as moderator or admin', function (string $role) {
    $this->post('/register', registrationData(['role' => $role]))->assertSessionHasErrors('role');

    expect(User::count())->toBe(0);
})->with(['moderator', 'admin']);

it('shows the role choice and 18+ tick box on the form', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Food business')
        ->assertSee('I confirm I am 18 or over')
        ->assertDontSee('value="admin"', false);
});
