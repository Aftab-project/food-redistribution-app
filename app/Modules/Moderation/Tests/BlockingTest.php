<?php

use App\Models\User;
use App\Modules\Accounts\Actions\DeleteAccount;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\BlockUser;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Requests\Notifications\RequestMatched;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\Notification;

// Issue #12: blocking. A block works both ways: neither person sees the other's listings
// or requests, neither can reserve from the other, and neither is told about the other's
// listings through request matching. People can see and undo their blocks.

// Every test uses the pretend postcodes.io, a donor with a listing, and someone else.
beforeEach(function () {
    fakePostcodesIo();
    $this->listing = Listing::factory()->create();
    $this->donor = $this->listing->donor;
    $this->other = User::factory()->create();
});

// The search page from the listing's own spot, 1 km around.
function nearbySearch(): string
{
    return route('search.results', ['latitude' => 51.501009, 'longitude' => -0.141588, 'radius' => 1]);
}

// Make a block from one person to another.
function block(User $from, User $to): void
{
    Block::query()->create(['blocker_id' => $from->id, 'blocked_id' => $to->id, 'blocked_from' => 'Test']);
}

// --- Blocking and unblocking ---

// Blocking from a listing page saves the block and goes to "Blocked people", by listing title not name.
it('lets a user block the donor from a listing page', function () {
    $this->actingAs($this->other)->get(route('listings.show', $this->listing))->assertSee('Block the person who posted this');

    $this->actingAs($this->other)->post(route('blocks.listing', $this->listing))
        ->assertRedirect(route('blocks.index'));

    expect(Block::where('blocker_id', $this->other->id)->where('blocked_id', $this->donor->id)->exists())->toBeTrue();

    $this->actingAs($this->other)->get(route('blocks.index'))
        ->assertOk()
        ->assertSee('Listing: Tins of chickpeas')
        ->assertDontSee($this->donor->name);
});

// Blocking from a request on the board blocks the person who asked.
it('lets a user block the person who asked from a request', function () {
    $foodRequest = FoodRequest::factory()->create();

    $this->actingAs($this->other)->post(route('blocks.request', $foodRequest))->assertRedirect(route('blocks.index'));

    expect(Block::where('blocker_id', $this->other->id)->where('blocked_id', $foodRequest->user_id)->exists())->toBeTrue();
});

// A donor can block someone who reserved their food, but nobody else can use that button.
it('lets a donor block someone who reserved their food', function () {
    $reservation = Reservation::factory()->create(['listing_id' => $this->listing->id, 'user_id' => $this->other->id]);

    $this->actingAs(User::factory()->create())->post(route('blocks.reservation', $reservation))->assertForbidden();
    $this->actingAs($this->other)->post(route('blocks.reservation', $reservation))->assertForbidden();

    $this->actingAs($this->donor)->post(route('blocks.reservation', $reservation))->assertRedirect(route('blocks.index'));

    expect(Block::where('blocker_id', $this->donor->id)->where('blocked_id', $this->other->id)->exists())->toBeTrue();
});

// Nobody can block themselves through their own listing or request.
it('does not let people block themselves', function () {
    $foodRequest = FoodRequest::factory()->create(['user_id' => $this->donor->id]);

    $this->actingAs($this->donor)->post(route('blocks.listing', $this->listing))->assertForbidden();
    $this->actingAs($this->donor)->post(route('blocks.request', $foodRequest))->assertForbidden();

    expect(Block::count())->toBe(0);
});

// Blocking the same person twice still only saves one block.
it('saves only one block for the same person', function () {
    app(BlockUser::class)->handle($this->other, $this->donor, 'Listing: one');
    app(BlockUser::class)->handle($this->other, $this->donor, 'Request: two');

    expect(Block::count())->toBe(1);
});

// Once blocked, the donor's other things can't be used to block again (they're hidden).
it('hides the block button once someone is blocked', function () {
    $foodRequest = FoodRequest::factory()->create(['user_id' => $this->donor->id]);
    block($this->other, $this->donor);

    $this->actingAs($this->other)->post(route('blocks.request', $foodRequest))->assertForbidden();
});

// People can undo their own blocks, and the listing shows again.
it('lets a user undo their block', function () {
    block($this->other, $this->donor);
    $block = Block::first();

    $this->actingAs($this->other)->delete(route('blocks.destroy', $block))->assertRedirect(route('blocks.index'));

    expect(Block::count())->toBe(0);
    $this->actingAs($this->other)->get(route('listings.show', $this->listing))->assertOk();
});

// Nobody else can undo someone's block.
it('does not let other people undo a block', function () {
    block($this->other, $this->donor);

    $this->actingAs($this->donor)->delete(route('blocks.destroy', Block::first()))->assertForbidden();
    $this->actingAs(User::factory()->create())->delete(route('blocks.destroy', Block::first()))->assertForbidden();

    expect(Block::count())->toBe(1);
});

// The "Blocked people" page only shows the person's own blocks.
it('only shows people their own blocks', function () {
    block($this->other, $this->donor);

    $this->actingAs($this->donor)->get(route('blocks.index'))->assertSee('You haven\'t blocked anyone.');
});

// --- What a block hides, both ways round ---

// Search hides the listing from the person who blocked, and from the person who was blocked.
it('hides blocked people\'s listings in search, both ways', function (string $direction) {
    $direction === 'blocker' ? block($this->other, $this->donor) : block($this->donor, $this->other);
    $shown = Listing::factory()->create(['title' => 'Fresh apples']);

    $this->actingAs($this->other)->get(nearbySearch())
        ->assertOk()
        ->assertDontSee('Tins of chickpeas')
        ->assertSee('Fresh apples');

    // Someone with no block still sees it.
    $this->actingAs(User::factory()->create())->get(nearbySearch())->assertSee('Tins of chickpeas');
})->with(['blocker', 'blocked']);

// The listing page itself (and its photos) can't be opened, either way round.
it('hides the listing page, both ways', function (string $direction) {
    $direction === 'blocker' ? block($this->other, $this->donor) : block($this->donor, $this->other);

    $this->actingAs($this->other)->get(route('listings.show', $this->listing))->assertForbidden();
    // The donor can still see their own listing.
    $this->actingAs($this->donor)->get(route('listings.show', $this->listing))->assertOk();
})->with(['blocker', 'blocked']);

// Neither person can reserve the other's food.
it('stops reservations between blocked people, both ways', function (string $direction) {
    $direction === 'blocker' ? block($this->other, $this->donor) : block($this->donor, $this->other);

    $this->actingAs($this->other)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();

    expect(Reservation::count())->toBe(0)
        ->and($this->listing->fresh()->portions)->toBe(4);
})->with(['blocker', 'blocked']);

// Without a block, reserving still works.
it('still allows reservations when nobody is blocked', function () {
    $this->actingAs($this->other)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertRedirect(route('reservations.index'));
});

// The Requests board hides requests from blocked people, both ways.
it('hides blocked people\'s requests on the board, both ways', function (string $direction) {
    $direction === 'blocker' ? block($this->other, $this->donor) : block($this->donor, $this->other);
    FoodRequest::factory()->create(['user_id' => $this->donor->id, 'title' => 'Basmati rice']);
    FoodRequest::factory()->create(['title' => 'Oat milk']);

    $this->actingAs($this->other)->get(route('requests.index', ['postcode' => 'SW1A 1AA', 'radius' => 2]))
        ->assertOk()
        ->assertDontSee('Basmati rice')
        ->assertSee('Oat milk');
})->with(['blocker', 'blocked']);

// Request matching doesn't tell a blocked person about the donor's new listing, either way.
it('sends no request-match notifications between blocked people, both ways', function (string $direction) {
    Notification::fake();
    $requester = User::factory()->create();
    $donor = User::factory()->create();
    $direction === 'blocker' ? block($requester, $donor) : block($donor, $requester);
    FoodRequest::factory()->create(['user_id' => $requester->id, 'title' => 'chickpeas']);
    $unblocked = FoodRequest::factory()->create(['title' => 'chickpeas']);

    $this->actingAs($donor)->post(route('listings.store'), listingFormData());

    Notification::assertNotSentTo($requester, RequestMatched::class);
    Notification::assertSentTo($unblocked->requester, RequestMatched::class);
})->with(['blocker', 'blocked']);

// --- Data rights ---

// Their blocks are in "Download my data", without the other person's name or id.
it('includes blocks in the data export', function () {
    $this->actingAs($this->other)->post(route('blocks.listing', $this->listing));

    $this->actingAs($this->other)->get(route('account.export.download'))
        ->assertOk()
        ->assertJsonPath('blocks.0.blocked_from', 'Listing: Tins of chickpeas')
        ->assertJsonMissingPath('blocks.0.blocked_id')
        ->assertDontSee($this->donor->name);
});

// Deleting either account deletes the block.
it('deletes blocks with the account', function (string $who) {
    block($this->other, $this->donor);

    app(DeleteAccount::class)->handle($who === 'blocker' ? $this->other : $this->donor);

    expect(Block::count())->toBe(0);
})->with(['blocker', 'blocked']);
