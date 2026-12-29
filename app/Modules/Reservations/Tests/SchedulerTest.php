<?php

use App\Modules\Listings\Jobs\EndFinishedListings;
use App\Modules\Reservations\Notifications\ReservationExpired;
use App\Modules\Reservations\Notifications\ReservationUseByExpired;
use Illuminate\Support\Facades\Notification;
use App\Models\User;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Jobs\ExpireUseByListings;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Jobs\ExpireUnconfirmedReservations;
use App\Modules\Reservations\Jobs\MarkNoShows;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Console\Scheduling\Schedule;

// Issue #9: the scheduled jobs for use-by expiry, unconfirmed reservations and no-shows.
// The factory listing has use-by in 3 days and pickup tomorrow from 10am to noon.

// Before each test: a listing with 2 portions left and a recipient.
beforeEach(function () {
    $this->listing = Listing::factory()->create(['portions' => 2]);
    $this->recipient = User::factory()->create();
});

// A reservation of 1 portion on the test listing, in the given state.
function scheduledReservation(ReservationStatus $status): Reservation
{
    return Reservation::factory()->status($status)->create([
        'listing_id' => test()->listing->id,
        'user_id' => test()->recipient->id,
        'portions' => 1,
    ]);
}

// Run a job the way the queue would.
function runJob(object $job): void
{
    app()->call([$job, 'handle']);
}

// --- Use-by expiry ---

it('withdraws a listing once its use-by date has passed and expires its open reservations', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);
    $confirmed = scheduledReservation(ReservationStatus::Confirmed);
    $collected = scheduledReservation(ReservationStatus::Collected);

    // The day after the use-by date.
    $this->travelTo(today()->addDays(4)->setTime(9, 0));
    runJob(new ExpireUseByListings);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Withdrawn)
        ->and($pending->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($collected->fresh()->status)->toBe(ReservationStatus::Collected);
});

it('leaves a listing alone on its use-by day', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDays(3)->setTime(23, 59));
    runJob(new ExpireUseByListings);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Active)
        ->and($pending->fresh()->status)->toBe(ReservationStatus::Pending);
});

it('does not withdraw best-before food after its date', function () {
    $this->listing->update(['date_type' => DateType::BestBefore]);

    $this->travelTo(today()->addDays(10));
    runJob(new ExpireUseByListings);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Active);
});

it('changes nothing if the use-by job runs twice', function () {
    scheduledReservation(ReservationStatus::Confirmed);

    $this->travelTo(today()->addDays(4));
    runJob(new ExpireUseByListings);
    $after = [$this->listing->fresh()->toArray(), Reservation::sole()->toArray()];
    runJob(new ExpireUseByListings);

    expect([$this->listing->fresh()->toArray(), Reservation::sole()->toArray()])->toBe($after);
});

// --- Unconfirmed reservations ---

it('expires a Pending reservation once the pickup window starts', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);
    $confirmed = scheduledReservation(ReservationStatus::Confirmed);

    // Tomorrow at 10am, when the pickup window starts.
    $this->travelTo(today()->addDay()->setTime(10, 0));
    runJob(new ExpireUnconfirmedReservations);

    expect($pending->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Confirmed);
});

it('leaves a Pending reservation alone before the pickup window starts', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(9, 59));
    runJob(new ExpireUnconfirmedReservations);

    expect($pending->fresh()->status)->toBe(ReservationStatus::Pending);
});

it('changes nothing if the unconfirmed job runs twice', function () {
    scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(10, 30));
    runJob(new ExpireUnconfirmedReservations);
    $after = [$this->listing->fresh()->toArray(), Reservation::sole()->toArray()];
    runJob(new ExpireUnconfirmedReservations);

    expect([$this->listing->fresh()->toArray(), Reservation::sole()->toArray()])->toBe($after);
});

// --- No-shows ---

it('marks a Confirmed reservation as NoShow after the pickup window and puts the portions back', function () {
    $confirmed = scheduledReservation(ReservationStatus::Confirmed);
    $collected = scheduledReservation(ReservationStatus::Collected);

    // Tomorrow just after noon, when the pickup window has ended.
    $this->travelTo(today()->addDay()->setTime(12, 1));
    runJob(new MarkNoShows);

    expect($confirmed->fresh()->status)->toBe(ReservationStatus::NoShow)
        ->and($collected->fresh()->status)->toBe(ReservationStatus::Collected)
        ->and($this->listing->fresh()->portions)->toBe(3);
});

it('leaves a Confirmed reservation alone during the pickup window', function () {
    $confirmed = scheduledReservation(ReservationStatus::Confirmed);

    $this->travelTo(today()->addDay()->setTime(11, 30));
    runJob(new MarkNoShows);

    expect($confirmed->fresh()->status)->toBe(ReservationStatus::Confirmed)
        ->and($this->listing->fresh()->portions)->toBe(2);
});

it('puts the portions back only once if the no-show job runs twice', function () {
    scheduledReservation(ReservationStatus::Confirmed);

    $this->travelTo(today()->addDay()->setTime(13, 0));
    runJob(new MarkNoShows);
    runJob(new MarkNoShows);

    expect(Reservation::sole()->status)->toBe(ReservationStatus::NoShow)
        ->and($this->listing->fresh()->portions)->toBe(3);
});

// --- The schedule ---

it('schedules all three jobs every five minutes', function () {
    $events = collect(app(Schedule::class)->events());

    foreach ([ExpireUseByListings::class, ExpireUnconfirmedReservations::class, MarkNoShows::class] as $job) {
        $event = $events->first(fn ($event) => $event->description === $job);
        expect($event)->not->toBeNull()
            ->and($event->expression)->toBe('*/5 * * * *');
    }
});

// --- Portions on expiry ---

it('puts the portions back once when an unconfirmed reservation expires on an active listing', function () {
    scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(10, 0));
    runJob(new ExpireUnconfirmedReservations);
    runJob(new ExpireUnconfirmedReservations);

    expect(Reservation::sole()->status)->toBe(ReservationStatus::Expired)
        ->and($this->listing->fresh()->portions)->toBe(3);
});

it('does not put the portions back when the listing expires for its use-by date', function () {
    scheduledReservation(ReservationStatus::Pending);
    scheduledReservation(ReservationStatus::Confirmed);

    $this->travelTo(today()->addDays(4));
    runJob(new ExpireUseByListings);
    runJob(new ExpireUseByListings);

    expect(Reservation::pluck('status')->all())->toBe([ReservationStatus::Expired, ReservationStatus::Expired])
        ->and($this->listing->fresh()->portions)->toBe(2);
});

// --- Ended pickup windows ---

it('marks a listing as Ended once its pickup window has ended and expires its Pending reservations', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);
    $confirmed = scheduledReservation(ReservationStatus::Confirmed);

    // One minute after the pickup window ended (tomorrow at noon).
    $this->travelTo(today()->addDay()->setTime(12, 1));
    runJob(new EndFinishedListings);

    // Confirmed ones are left for MarkNoShows.
    expect($this->listing->fresh()->status)->toBe(ListingStatus::Ended)
        ->and($pending->fresh()->status)->toBe(ReservationStatus::Expired)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Confirmed);
});

it('leaves a listing alone while its pickup window is still open', function () {
    $pending = scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(11, 59));
    runJob(new EndFinishedListings);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Active)
        ->and($pending->fresh()->status)->toBe(ReservationStatus::Pending);
});

it('does not change withdrawn listings when their pickup window ends', function () {
    $this->listing->forceFill(['status' => ListingStatus::Withdrawn])->save();

    $this->travelTo(today()->addDays(2));
    runJob(new EndFinishedListings);

    expect($this->listing->fresh()->status)->toBe(ListingStatus::Withdrawn);
});

it('tells the recipient the donor did not confirm in time when a listing ends', function () {
    Notification::fake();
    $pending = scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(12, 1));
    runJob(new EndFinishedListings);

    Notification::assertSentTo($pending->recipient, ReservationExpired::class);
    Notification::assertNotSentTo($pending->recipient, ReservationUseByExpired::class);
});

it('changes nothing if the ended listings job runs twice', function () {
    scheduledReservation(ReservationStatus::Pending);

    $this->travelTo(today()->addDay()->setTime(12, 1));
    runJob(new EndFinishedListings);
    $after = [$this->listing->fresh()->toArray(), Reservation::sole()->toArray()];

    runJob(new EndFinishedListings);

    expect([$this->listing->fresh()->toArray(), Reservation::sole()->toArray()])->toBe($after);
});

it('schedules the ended listings job every five minutes', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => $event->description === EndFinishedListings::class);

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *');
});
