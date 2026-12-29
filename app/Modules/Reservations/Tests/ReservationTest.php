<?php

use App\Models\User;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Actions\ClaimPortions;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Validation\ValidationException;

// Issue #8: reserving food, the state rules, and who can do what.

// Before each test: a donor, a recipient, and a listing with 4 portions.
beforeEach(function () {
    $this->donor = User::factory()->create();
    $this->recipient = User::factory()->create();
    $this->listing = Listing::factory()->create(['user_id' => $this->donor->id, 'portions' => 4]);
});

// A reservation on the test listing, made by the recipient, in the given state.
function makeReservation(ReservationStatus $status, int $portions = 1): Reservation
{
    return Reservation::factory()->status($status)->create([
        'listing_id' => test()->listing->id,
        'user_id' => test()->recipient->id,
        'portions' => $portions,
    ]);
}

// --- Reserving ---

it('lets a logged-in user reserve portions, which come off the listing', function () {
    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 3])
        ->assertRedirect(route('reservations.index'));

    $reservation = Reservation::sole();
    expect($reservation->status)->toBe(ReservationStatus::Pending)
        ->and($reservation->portions)->toBe(3)
        ->and($reservation->user_id)->toBe($this->recipient->id)
        ->and($this->listing->fresh()->portions)->toBe(1);
});

it('uses the atomic claim by default', function () {
    expect(config('reservations.claim_strategy'))->toBe('atomic');
});

it('reserves correctly with each claim method', function (string $strategy) {
    (new ClaimPortions($strategy))->handle($this->listing, $this->recipient, 2);

    expect(Reservation::sole()->portions)->toBe(2)
        ->and($this->listing->fresh()->portions)->toBe(2);
})->with(['atomic', 'lock', 'naive']);

it('refuses a claim for more portions than are left, with each method', function (string $strategy) {
    expect(fn () => (new ClaimPortions($strategy))->handle($this->listing, $this->recipient, 5))
        ->toThrow(ValidationException::class);

    expect(Reservation::count())->toBe(0)
        ->and($this->listing->fresh()->portions)->toBe(4);
})->with(['atomic', 'lock', 'naive']);

it('refuses a claim if the listing was withdrawn in the meantime, with each method', function (string $strategy) {
    // The policy check passed earlier, then the donor withdrew it before the claim ran.
    $stale = Listing::find($this->listing->id);
    $this->listing->forceFill(['status' => ListingStatus::Withdrawn])->save();

    expect(fn () => (new ClaimPortions($strategy))->handle($stale, $this->recipient, 1))
        ->toThrow(ValidationException::class);
    expect(Reservation::count())->toBe(0);
})->with(['atomic', 'lock', 'naive']);

it('shows a form error when asking for more portions than are left', function () {
    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 5])
        ->assertSessionHasErrors('portions');

    expect(Reservation::count())->toBe(0);
});

it('needs at least one portion', function () {
    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 0])
        ->assertSessionHasErrors('portions');
});

it('does not let the donor reserve their own listing', function () {
    $this->actingAs($this->donor)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();

    expect(Reservation::count())->toBe(0);
});

it('does not let anyone reserve a withdrawn listing', function () {
    $this->listing->forceFill(['status' => ListingStatus::Withdrawn])->save();

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();
});

it('does not let anyone reserve use-by food past its date', function () {
    $this->listing->update(['food_date' => today()->subDay()]);

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();

    // The claim itself refuses too, even without the policy check.
    expect(fn () => app(ClaimPortions::class)->handle($this->listing, $this->recipient, 1))
        ->toThrow(ValidationException::class);
});

it('lets people reserve best-before food past its date', function () {
    $this->listing->update(['date_type' => DateType::BestBefore, 'food_date' => today()->subDay()]);

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertRedirect(route('reservations.index'));
});

it('does not let anyone reserve when no portions are left', function () {
    $this->listing->update(['portions' => 0]);

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();
});

it('needs a login to reserve', function () {
    $this->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertRedirect(route('login'));
});

it('limits each person to 10 reservations an hour', function () {
    $this->listing->update(['portions' => 50]);

    foreach (range(1, 10) as $i) {
        $this->actingAs($this->recipient)
            ->post(route('reservations.store', $this->listing), ['portions' => 1])
            ->assertRedirect();
    }

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertTooManyRequests();
});

it('shows the Reserve form to others but not to the donor', function () {
    $this->actingAs($this->recipient)->get(route('listings.show', $this->listing))->assertSee('Reserve');
    $this->actingAs($this->donor)->get(route('listings.show', $this->listing))->assertDontSee('How many portions?');
});

// --- The state rules (every pair of states) ---

// The changes that should be allowed. Every other pair must be blocked.
const ALLOWED_CHANGES = [
    'pending>confirmed', 'pending>cancelled', 'pending>expired',
    'confirmed>collected', 'confirmed>cancelled', 'confirmed>no_show', 'confirmed>expired',
];

// Every pair of states, e.g. "pending>confirmed".
dataset('every change', function () {
    foreach (ReservationStatus::cases() as $from) {
        foreach (ReservationStatus::cases() as $to) {
            yield "{$from->value}>{$to->value}" => [$from, $to];
        }
    }
});

it('only allows the listed changes between states', function (ReservationStatus $from, ReservationStatus $to) {
    $reservation = makeReservation($from);
    $allowed = in_array("{$from->value}>{$to->value}", ALLOWED_CHANGES, true);

    if ($allowed) {
        app(ChangeReservationStatus::class)->handle($reservation, $to);
        expect($reservation->status)->toBe($to);
    } else {
        expect(fn () => app(ChangeReservationStatus::class)->handle($reservation, $to))
            ->toThrow(InvalidStatusChange::class);
        expect($reservation->fresh()->status)->toBe($from);
    }
})->with('every change');

it('does not apply a change if the reservation changed in the meantime', function () {
    $reservation = makeReservation(ReservationStatus::Pending);
    $stale = Reservation::find($reservation->id);

    // The recipient cancels first, then the donor's old copy tries to cancel too.
    app(ChangeReservationStatus::class)->handle($reservation, ReservationStatus::Cancelled);

    expect(fn () => app(ChangeReservationStatus::class)->handle($stale, ReservationStatus::Cancelled))
        ->toThrow(InvalidStatusChange::class);
});

// --- Portions going back ---

it('puts the portions back when the recipient cancels', function (ReservationStatus $from) {
    $this->listing->update(['portions' => 1]); // 3 of the 4 are reserved
    $reservation = makeReservation($from, 3);

    $this->actingAs($this->recipient)
        ->patch(route('reservations.cancel', $reservation))
        ->assertRedirect();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($this->listing->fresh()->portions)->toBe(4);
})->with([ReservationStatus::Pending, ReservationStatus::Confirmed]);

it('puts the portions back when the donor cancels', function () {
    $this->listing->update(['portions' => 2]);
    $reservation = makeReservation(ReservationStatus::Confirmed, 2);

    $this->actingAs($this->donor)->patch(route('reservations.cancel', $reservation))->assertRedirect();

    expect($this->listing->fresh()->portions)->toBe(4);
});

it('puts the portions back on a no-show or expiry of an active listing, but not when collected', function (ReservationStatus $to, int $expected) {
    $this->listing->update(['portions' => 2]);
    $reservation = makeReservation(ReservationStatus::Confirmed, 2);

    app(ChangeReservationStatus::class)->handle($reservation, $to);

    expect($this->listing->fresh()->portions)->toBe($expected);
})->with([
    'no-show' => [ReservationStatus::NoShow, 4],
    'collected' => [ReservationStatus::Collected, 2],
    'expired' => [ReservationStatus::Expired, 4],
]);

it('puts the portions back only once if both sides cancel', function () {
    $this->listing->update(['portions' => 3]);
    $reservation = makeReservation(ReservationStatus::Pending, 1);

    $this->actingAs($this->recipient)->patch(route('reservations.cancel', $reservation));
    $this->actingAs($this->donor)->patch(route('reservations.cancel', $reservation))->assertForbidden();

    expect($this->listing->fresh()->portions)->toBe(4);
});

// --- Who can press which button ---

it('lets the donor confirm a Pending reservation', function () {
    $reservation = makeReservation(ReservationStatus::Pending);

    $this->actingAs($this->donor)->patch(route('reservations.confirm', $reservation))->assertRedirect();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Confirmed);
});

it('lets the donor mark a Confirmed reservation as collected', function () {
    $reservation = makeReservation(ReservationStatus::Confirmed);

    $this->actingAs($this->donor)->patch(route('reservations.collect', $reservation))->assertRedirect();

    expect($reservation->fresh()->status)->toBe(ReservationStatus::Collected);
});

it('does not let the recipient confirm or collect', function (string $action, ReservationStatus $from) {
    $reservation = makeReservation($from);

    $this->actingAs($this->recipient)->patch(route("reservations.{$action}", $reservation))->assertForbidden();

    expect($reservation->fresh()->status)->toBe($from);
})->with([
    'confirm' => ['confirm', ReservationStatus::Pending],
    'collect' => ['collect', ReservationStatus::Confirmed],
]);

it('does not let a stranger confirm, collect or cancel', function (string $action, ReservationStatus $from) {
    $reservation = makeReservation($from);

    $this->actingAs(User::factory()->create())->patch(route("reservations.{$action}", $reservation))->assertForbidden();

    expect($reservation->fresh()->status)->toBe($from);
})->with([
    'confirm' => ['confirm', ReservationStatus::Pending],
    'collect' => ['collect', ReservationStatus::Confirmed],
    'cancel' => ['cancel', ReservationStatus::Pending],
]);

it('blocks buttons that would break the state rules', function (string $action, ReservationStatus $from) {
    $reservation = makeReservation($from);

    $this->actingAs($this->donor)->patch(route("reservations.{$action}", $reservation))->assertForbidden();

    expect($reservation->fresh()->status)->toBe($from);
})->with([
    'collect before confirming' => ['collect', ReservationStatus::Pending],
    'confirm twice' => ['confirm', ReservationStatus::Confirmed],
    'cancel after collection' => ['cancel', ReservationStatus::Collected],
    'confirm after cancelling' => ['confirm', ReservationStatus::Cancelled],
    'cancel after a no-show' => ['cancel', ReservationStatus::NoShow],
    'collect after expiry' => ['collect', ReservationStatus::Expired],
]);

// --- The pickup address ---

it('hides the pickup address until the reservation is Confirmed', function () {
    $reservation = makeReservation(ReservationStatus::Pending);

    // Pending: hidden on the listing page and on My reservations.
    $this->actingAs($this->recipient)->get(route('listings.show', $this->listing))->assertDontSee('10 Secret Street');
    $this->actingAs($this->recipient)->get(route('reservations.index'))->assertDontSee('10 Secret Street');

    // The donor confirms. Now the recipient sees it on both pages.
    $this->actingAs($this->donor)->patch(route('reservations.confirm', $reservation));

    $this->actingAs($this->recipient)->get(route('listings.show', $this->listing))->assertSee('10 Secret Street');
    $this->actingAs($this->recipient)->get(route('reservations.index'))->assertSee('10 Secret Street');
});

it('does not show the address to other users, even after someone else is confirmed', function () {
    makeReservation(ReservationStatus::Confirmed);

    $this->actingAs(User::factory()->create())
        ->get(route('listings.show', $this->listing))
        ->assertDontSee('10 Secret Street');
});

it('hides the address again once the reservation is cancelled', function (ReservationStatus $status) {
    makeReservation($status);

    $this->actingAs($this->recipient)->get(route('reservations.index'))->assertDontSee('10 Secret Street');
})->with([ReservationStatus::Cancelled, ReservationStatus::Pending]);

// --- The pages ---

it('shows only my own reservations on My reservations', function () {
    makeReservation(ReservationStatus::Pending);
    $otherListing = Listing::factory()->create(['title' => 'Someone else\'s bread']);
    Reservation::factory()->create(['listing_id' => $otherListing->id]);

    $this->actingAs($this->recipient)
        ->get(route('reservations.index'))
        ->assertOk()
        ->assertSee('Tins of chickpeas')
        ->assertDontSee('Someone else\'s bread');
});

it('shows requests for my food on My listings, with the right buttons', function () {
    makeReservation(ReservationStatus::Pending);

    $this->actingAs($this->donor)
        ->get(route('listings.mine'))
        ->assertOk()
        ->assertSee('Requests for my food')
        ->assertSee($this->recipient->name)
        ->assertSee('Confirm')
        ->assertDontSee('Mark as collected');
});

it('does not show other donors\' requests on My listings', function () {
    makeReservation(ReservationStatus::Pending);

    $this->actingAs(User::factory()->create())
        ->get(route('listings.mine'))
        ->assertDontSee($this->recipient->name);
});

// --- Withdrawing a listing ---

// The donor withdraws the listing. Pending and Confirmed reservations are cancelled,
// but ones that already finished (like Collected) are left alone.
it('cancels open reservations when the donor withdraws the listing', function () {
    // Two open reservations and one that was already collected.
    $pending = makeReservation(ReservationStatus::Pending);
    $confirmed = makeReservation(ReservationStatus::Confirmed);
    $collected = makeReservation(ReservationStatus::Collected);

    // The donor presses Withdraw.
    $this->actingAs($this->donor)
        ->patch(route('listings.withdraw', $this->listing))
        ->assertRedirect(route('listings.mine'));

    // The open ones are now Cancelled, and the collected one hasn't changed.
    expect($pending->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($collected->fresh()->status)->toBe(ReservationStatus::Collected)
        ->and($this->listing->fresh()->status)->toBe(ListingStatus::Withdrawn);

    // The recipient can't see the pickup address any more.
    $this->actingAs($this->recipient)->get(route('reservations.index'))->assertDontSee('10 Secret Street');
});

// --- Ended pickup windows ---

it('does not let anyone reserve a listing whose pickup window has ended', function () {
    $this->listing->update(['pickup_starts_at' => now()->subHours(3), 'pickup_ends_at' => now()->subHour()]);

    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 1])
        ->assertForbidden();
    expect(Reservation::count())->toBe(0);
});

it('refuses a claim if the pickup window ended in the meantime, with each method', function (string $strategy) {
    // The policy check passed earlier, then the pickup window ended before the claim ran.
    $stale = Listing::find($this->listing->id);
    $this->travelTo($this->listing->pickup_ends_at->addMinute());

    expect(fn () => (new ClaimPortions($strategy))->handle($stale, $this->recipient, 1))
        ->toThrow(ValidationException::class);
    expect(Reservation::count())->toBe(0)
        ->and($this->listing->fresh()->portions)->toBe(4);
})->with(['atomic', 'lock', 'naive']);
