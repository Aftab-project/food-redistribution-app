<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// Issue #4: food business profiles and the "can post listings" check.

it('lets a food business save its business name and registration number', function () {
    $business = User::factory()->role(Role::FoodBusiness)->create();

    $this->actingAs($business)
        ->put(route('business-profile.update'), [
            'business_name' => 'Corner Bakery',
            'food_business_registration_number' => 'FBR-12345',
        ])
        ->assertRedirect(route('profile.edit'));

    $profile = $business->fresh()->businessProfile;
    expect($profile->business_name)->toBe('Corner Bakery')
        ->and($profile->food_business_registration_number)->toBe('FBR-12345');
});

it('requires a business name', function () {
    $business = User::factory()->role(Role::FoodBusiness)->create();

    $this->actingAs($business)
        ->put(route('business-profile.update'), ['business_name' => ''])
        ->assertSessionHasErrors('business_name');
});

it('does not let an individual add a business profile', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('business-profile.update'), ['business_name' => 'Fake Shop'])
        ->assertForbidden();

    expect($user->fresh()->businessProfile)->toBeNull();
});

it('shows the business profile form to food businesses only', function () {
    $this->actingAs(User::factory()->role(Role::FoodBusiness)->create())
        ->get('/profile')->assertSee('Food business registration number');

    $this->actingAs(User::factory()->create())
        ->get('/profile')->assertDontSee('Food business registration number');
});

it('stops a food business posting listings until it has a registration number', function () {
    $business = User::factory()->role(Role::FoodBusiness)->create();
    expect($business->canPostListings())->toBeFalse();

    $business->businessProfile()->create(['business_name' => 'Corner Bakery']);
    expect($business->fresh()->canPostListings())->toBeFalse();

    $business->fresh()->businessProfile->update(['food_business_registration_number' => 'FBR-12345']);
    expect($business->fresh()->canPostListings())->toBeTrue();
});

it('lets individuals post listings without a registration number', function () {
    expect(User::factory()->create()->canPostListings())->toBeTrue();
});
