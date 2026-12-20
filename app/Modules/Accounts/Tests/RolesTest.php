<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// Issue #4: only an admin can set roles, and the first admin is made with an Artisan command.

// A normal user tries to make themselves an admin. They're refused and stay an individual.
it('does not let a normal user make themselves admin through the role page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('admin.users.role', $user), ['role' => 'admin'])
        ->assertForbidden();

    expect($user->fresh()->role)->toBe(Role::Individual);
});

// A user sneaks a role into the profile form. The name changes, but the role doesn't.
it('ignores a role sent with the profile form', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch('/profile', [
        'name' => 'New Name',
        'email' => $user->email,
        'role' => 'admin',
    ]);

    expect($user->fresh()->role)->toBe(Role::Individual)
        ->and($user->fresh()->name)->toBe('New Name');
});

// A moderator tries to change someone's role. They're refused.
it('does not let moderators change roles', function () {
    $moderator = User::factory()->role(Role::Moderator)->create();
    $other = User::factory()->create();

    $this->actingAs($moderator)
        ->patch(route('admin.users.role', $other), ['role' => 'moderator'])
        ->assertForbidden();
});

// An admin gives someone the moderator role, then the admin role. Both work.
it('lets an admin give another user the moderator or admin role', function (Role $role) {
    $admin = User::factory()->role(Role::Admin)->create();
    $other = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $other), ['role' => $role->value])
        ->assertRedirect(route('admin.users.index'));

    expect($other->fresh()->role)->toBe($role);
})->with([Role::Moderator, Role::Admin]);

// An admin tries to change their own role. They're refused, so the last admin can't lock themselves out.
it('does not let an admin change their own role', function () {
    $admin = User::factory()->role(Role::Admin)->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $admin), ['role' => 'individual'])
        ->assertForbidden();
});

// A role that doesn't exist is rejected.
it('rejects a role that does not exist', function () {
    $admin = User::factory()->role(Role::Admin)->create();
    $other = User::factory()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.role', $other), ['role' => 'superuser'])
        ->assertSessionHasErrors('role');
});

// Only admins can open the "Manage users" page.
it('only shows the user list to admins', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs(User::factory()->role(Role::Admin)->create())->get(route('admin.users.index'))->assertOk();
});

// The terminal command makes the first admin account.
it('creates the first admin with the Artisan command', function () {
    $this->artisan('accounts:create-admin', [
        '--name' => 'Site Admin',
        '--email' => 'admin@example.com',
        '--password' => 'secret-password',
    ])->assertSuccessful();

    $admin = User::where('email', 'admin@example.com')->first();
    expect($admin->role)->toBe(Role::Admin)
        ->and($admin->age_confirmed_at)->not->toBeNull();
});

// The command refuses to make a second admin when one already exists.
it('refuses to create another admin with the command when one exists', function () {
    User::factory()->role(Role::Admin)->create();

    $this->artisan('accounts:create-admin', [
        '--name' => 'Second Admin',
        '--email' => 'second@example.com',
        '--password' => 'secret-password',
    ])->assertFailed();

    expect(User::where('email', 'second@example.com')->exists())->toBeFalse();
});
