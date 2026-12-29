<?php

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;

// Issue #6: who can see, edit and withdraw a listing, and keeping the pickup address private.

// Every test here uses the pretend postcodes.io (see tests/Pest.php).
beforeEach(fn () => fakePostcodesIo());

// Another logged-in user can open the listing page, but the exact address isn't on it.
it('hides the pickup address from other users', function () {
    $listing = Listing::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('listings.show', $listing))
        ->assertOk()
        ->assertSee('Tins of chickpeas')
        ->assertSee('SW1A 1AA')
        ->assertDontSee('10 Secret Street')
        ->assertSee('Shown once your reservation is confirmed.');
});

// The donor can see their own address.
it('shows the pickup address to the donor', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)
        ->get(route('listings.show', $listing))
        ->assertSee('10 Secret Street');
});

// Only the donor passes the address permission check.
it('only lets the donor view the address', function () {
    $listing = Listing::factory()->create();

    expect($listing->donor->can('viewAddress', $listing))->toBeTrue()
        ->and(User::factory()->create()->can('viewAddress', $listing))->toBeFalse();
});

// The address is left out when a listing is turned into JSON, so it can't leak by accident.
it('leaves the pickup address out of JSON', function () {
    $listing = Listing::factory()->create();

    expect($listing->toArray())->not->toHaveKey('pickup_address');
});

// Someone who isn't logged in can't see a listing.
it('needs the user to be logged in to view a listing', function () {
    $this->get(route('listings.show', Listing::factory()->create()))->assertRedirect('/login');
});

// The donor can edit their own listing.
it('lets the donor edit their listing', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)->get(route('listings.edit', $listing))->assertOk();

    $this->actingAs($listing->donor)
        ->put(route('listings.update', $listing), listingFormData(['title' => 'Tins of lentils', 'portions' => 2]))
        ->assertRedirect(route('listings.show', $listing));

    expect($listing->fresh()->title)->toBe('Tins of lentils')
        ->and($listing->fresh()->portions)->toBe(2);
});

// Editing uses the same rules, so a past use-by date is still rejected.
it('checks the same rules when editing', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)
        ->put(route('listings.update', $listing), listingFormData(['food_date' => today()->subDay()->toDateString()]))
        ->assertSessionHasErrors('food_date');
});

// Someone else can't open the edit form, save changes or withdraw the listing.
it('only lets the owner edit or withdraw a listing', function () {
    $listing = Listing::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->get(route('listings.edit', $listing))->assertForbidden();
    $this->actingAs($other)->put(route('listings.update', $listing), listingFormData(['title' => 'Hacked']))->assertForbidden();
    $this->actingAs($other)->patch(route('listings.withdraw', $listing))->assertForbidden();

    expect($listing->fresh()->title)->toBe('Tins of chickpeas')
        ->and($listing->fresh()->status)->toBe(ListingStatus::Active);
});

// The donor withdraws their listing. Others can't see it any more, but the donor still can.
it('lets the donor withdraw a listing and hides it from others', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)
        ->patch(route('listings.withdraw', $listing))
        ->assertRedirect(route('listings.mine'));

    expect($listing->fresh()->status)->toBe(ListingStatus::Withdrawn);
    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertForbidden();
    $this->actingAs($listing->donor)->get(route('listings.show', $listing))->assertOk();
});

// A withdrawn listing can't be edited any more.
it('does not let a withdrawn listing be edited', function () {
    $listing = Listing::factory()->create(['status' => ListingStatus::Withdrawn]);

    $this->actingAs($listing->donor)->get(route('listings.edit', $listing))->assertForbidden();
});

// Food past its use-by date is never shown to other people.
it('does not show food past its use-by date to others', function () {
    $listing = Listing::factory()->create(['food_date' => today()->subDay()]);

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertForbidden();
});

// "My listings" only shows the logged-in person's own listings.
it('only shows the donor their own listings on My listings', function () {
    $mine = Listing::factory()->create(['title' => 'My bread']);
    Listing::factory()->create(['title' => 'Someone else\'s rice']);

    $this->actingAs($mine->donor)
        ->get(route('listings.mine'))
        ->assertOk()
        ->assertSee('My bread')
        ->assertDontSee('Someone else\'s rice');
});

// Their listings, with the address, are included in "Download my data".
it('includes the donor\'s listings in the data export', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)
        ->get(route('account.export.download'))
        ->assertJsonPath('listings.0.title', 'Tins of chickpeas')
        ->assertJsonPath('listings.0.pickup_address', '10 Secret Street, London');
});

// Deleting the account deletes their listings too.
it('removes the donor\'s listings when the account is deleted', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($listing->donor)->delete('/profile', ['password' => 'password']);

    expect(Listing::count())->toBe(0);
});

// After the pickup window ends, only the donor can open the listing, and it says why.
it('hides a listing from other people once its pickup window has ended', function () {
    $listing = Listing::factory()->create([
        'pickup_starts_at' => now()->subHours(3),
        'pickup_ends_at' => now()->subHour(),
    ]);

    $this->actingAs(User::factory()->create())->get(route('listings.show', $listing))->assertForbidden();
    $this->actingAs($listing->donor)->get(route('listings.show', $listing))->assertOk();
});

// The donor sees the "Ended" status on My listings and a note on the listing page.
it('shows the donor that a listing has ended', function () {
    $listing = Listing::factory()->create(['status' => ListingStatus::Ended]);

    $this->actingAs($listing->donor)->get(route('listings.mine'))->assertSee('Ended');
    $this->actingAs($listing->donor)->get(route('listings.show', $listing))
        ->assertSee('The pickup time for this listing has ended.', false);
});
