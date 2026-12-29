<?php

use App\Models\User;
use App\Modules\Listings\Models\Listing;

// How the pickup window is written on the page: the date once if it starts and ends on
// the same day, otherwise both dates.

// Every test here uses the pretend postcodes.io (see tests/Pest.php).
beforeEach(fn () => fakePostcodesIo());

it('shows the date once when the pickup window is on one day', function () {
    $listing = Listing::factory()->make([
        'pickup_starts_at' => '2026-12-30 17:00',
        'pickup_ends_at' => '2026-12-30 19:06',
    ]);

    expect($listing->pickupWindowLabel())->toBe('30 December 2026, 17:00 to 19:06');
});

it('shows both dates when the pickup window runs over two days', function () {
    $listing = Listing::factory()->make([
        'pickup_starts_at' => '2026-12-30 17:00',
        'pickup_ends_at' => '2026-12-31 09:00',
    ]);

    expect($listing->pickupWindowLabel())->toBe('30 December 2026, 17:00 to 31 December 2026, 09:00');
});

// The same words appear on the listing page, My listings and My reservations.
it('uses the same pickup wording on every page', function () {
    $this->travelTo('2026-12-29 12:00');
    $listing = Listing::factory()->create([
        'pickup_starts_at' => '2026-12-30 17:00',
        'pickup_ends_at' => '2026-12-30 19:06',
    ]);
    $recipient = User::factory()->create();
    $this->actingAs($recipient)->post(route('reservations.store', $listing), ['portions' => 1]);

    $this->actingAs($recipient)->get(route('listings.show', $listing))->assertSee('30 December 2026, 17:00 to 19:06');
    $this->actingAs($recipient)->get(route('reservations.index'))->assertSee('30 December 2026, 17:00 to 19:06');
    $this->actingAs($listing->donor)->get(route('listings.mine'))->assertSee('30 December 2026, 17:00 to 19:06');
});
