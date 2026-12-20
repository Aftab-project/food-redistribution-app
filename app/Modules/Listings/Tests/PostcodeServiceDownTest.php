<?php

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Support\Facades\Http;

// Issue #6: what happens when postcodes.io is down.
// These tests are in their own file because they need a different pretend postcodes.io
// from the one the other listing tests use.

// postcodes.io sends back a server error. A friendly error is shown, and nothing is saved.
it('shows a friendly error when postcodes.io has a server error', function () {
    Http::preventStrayRequests();
    Http::fake(['api.postcodes.io/*' => Http::response(null, 500)]);

    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData())
        ->assertSessionHasErrors(['postcode' => 'We couldn\'t check your postcode just now. Please try again in a few minutes.']);

    expect(Listing::count())->toBe(0);
});

// postcodes.io can't be reached at all. A friendly error is shown, and nothing is saved.
it('shows a friendly error when postcodes.io cannot be reached', function () {
    Http::preventStrayRequests();
    Http::fake(['api.postcodes.io/*' => Http::failedConnection()]);

    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData())
        ->assertSessionHasErrors(['postcode' => 'We couldn\'t check your postcode just now. Please try again in a few minutes.']);

    expect(Listing::count())->toBe(0);
});
