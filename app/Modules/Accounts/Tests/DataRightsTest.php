<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use Illuminate\Support\Facades\DB;

// Issue #4: "Download my data" and "Delete my account".

it('shows the Download my data page', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('account.export'))
        ->assertOk()
        ->assertSee('Download my data');
});

it('needs the user to be logged in to export', function () {
    $this->get(route('account.export.download'))->assertRedirect('/login');
});

it('downloads a JSON file with only the user\'s own data', function () {
    $user = User::factory()->role(Role::FoodBusiness)->create(['email' => 'me@example.com']);
    $user->businessProfile()->create(['business_name' => 'My Shop', 'food_business_registration_number' => 'FBR-1']);

    $other = User::factory()->role(Role::FoodBusiness)->create(['email' => 'other@example.com']);
    $other->businessProfile()->create(['business_name' => 'Other Shop']);

    $response = $this->actingAs($user)->get(route('account.export.download'));

    $response->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="my-data.json"')
        ->assertJsonPath('account.id', $user->id)
        ->assertJsonPath('account.email', 'me@example.com')
        ->assertJsonPath('account.role', 'food_business')
        ->assertJsonPath('business_profile.business_name', 'My Shop');

    expect($response->getContent())
        ->not->toContain('other@example.com')
        ->not->toContain('Other Shop')
        ->not->toContain('"password"');
});

it('deletes the account, its personal data and logs the user out', function () {
    $user = User::factory()->role(Role::FoodBusiness)->create();
    $user->businessProfile()->create(['business_name' => 'My Shop']);
    DB::table('sessions')->insert([
        'id' => 'old-session', 'user_id' => $user->id, 'ip_address' => '127.0.0.1',
        'user_agent' => 'Test', 'payload' => '', 'last_activity' => time(),
    ]);

    $this->actingAs($user)
        ->delete('/profile', ['password' => 'password'])
        ->assertRedirect('/');

    $this->assertGuest();
    expect(User::find($user->id))->toBeNull()
        ->and(DB::table('business_profiles')->where('user_id', $user->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();
});

it('does not delete the account with the wrong password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->delete('/profile', ['password' => 'wrong-password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password')
        ->assertRedirect('/profile');

    expect($user->fresh())->not->toBeNull();
});

it('only lets users export or delete their own account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    expect($user->can('export', $other))->toBeFalse()
        ->and($user->can('delete', $other))->toBeFalse()
        ->and($user->can('export', $user))->toBeTrue()
        ->and($user->can('delete', $user))->toBeTrue();
});
