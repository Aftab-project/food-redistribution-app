<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// Issue #4: registration with a role and the 18+ confirmation.

// A filled-in sign-up form that the tests below can reuse.
// Each test can swap out any field to try something different.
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

// An individual signs up. Their role and the time they confirmed they're 18+ are saved,
// and they're logged in.
it('registers an individual and saves when they confirmed they are 18 or over', function () {
    $this->freezeSecond();

    $this->post('/register', registrationData())->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'sam@example.com')->first();
    expect($user->role)->toBe(Role::Individual)
        ->and($user->age_confirmed_at->equalTo(now()))->toBeTrue();
    $this->assertAuthenticatedAs($user);
});

// Someone signs up as a food business and gets that role.
it('registers a food business', function () {
    $this->post('/register', registrationData(['role' => 'food_business']));

    expect(User::where('email', 'sam@example.com')->first()->role)->toBe(Role::FoodBusiness);
});

// Without the 18+ box ticked, no account is made.
it('fails without the 18+ tick box', function () {
    $this->post('/register', registrationData(['age_confirmed' => null]))
        ->assertSessionHasErrors('age_confirmed');

    $this->assertGuest();
    expect(User::count())->toBe(0);
});

// Without picking a role, no account is made.
it('fails without a role', function () {
    $this->post('/register', registrationData(['role' => null]))->assertSessionHasErrors('role');

    expect(User::count())->toBe(0);
});

// Someone tries to sign up as a moderator or an admin. They're refused.
it('does not let a new user register as moderator or admin', function (string $role) {
    $this->post('/register', registrationData(['role' => $role]))->assertSessionHasErrors('role');

    expect(User::count())->toBe(0);
})->with(['moderator', 'admin']);

// The sign-up form shows the role choice and the 18+ box, but no admin option.
it('shows the role choice and 18+ tick box on the form', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('Food business')
        ->assertSee('I confirm I am 18 or over')
        ->assertDontSee('value="admin"', false);
});
