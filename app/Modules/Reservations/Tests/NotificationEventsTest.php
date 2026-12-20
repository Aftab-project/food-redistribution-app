<?php

use App\Models\User;
use App\Modules\Listings\Jobs\ExpireUseByListings;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingTakenDown;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Jobs\ExpireUnconfirmedReservations;
use App\Modules\Reservations\Jobs\MarkNoShows;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Notifications\ReservationCancelled;
use App\Modules\Reservations\Notifications\ReservationConfirmed;
use App\Modules\Reservations\Notifications\ReservationExpired;
use App\Modules\Reservations\Notifications\ReservationMade;
use App\Modules\Reservations\Notifications\ReservationNoShow;
use App\Modules\Reservations\Notifications\ReservationUseByExpired;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

// Issue #10: each event sends the right in-app notification to the right person only,
// and running a scheduler job twice never sends it twice.
// The factory listing has use-by in 3 days and pickup tomorrow from 10am to noon.

// Before each test: a donor, a recipient, a listing with 4 portions, and fake notifications
// (Laravel records what would be sent instead of saving it).
beforeEach(function () {
    $this->donor = User::factory()->create();
    $this->recipient = User::factory()->create();
    $this->listing = Listing::factory()->create(['user_id' => $this->donor->id, 'portions' => 4]);

    Notification::fake();
});

// A reservation of 1 portion by the recipient, in the given state.
function notifiedReservation(ReservationStatus $status): Reservation
{
    return Reservation::factory()->status($status)->create([
        'listing_id' => test()->listing->id,
        'user_id' => test()->recipient->id,
    ]);
}

// Run a job the way the queue would.
function runNotifyJob(object $job): void
{
    app()->call([$job, 'handle']);
}

it('tells the donor about a new reservation', function () {
    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 2]);

    Notification::assertSentTo($this->donor, ReservationMade::class,
        fn ($n) => str_contains($n->message, '2 portions of "Tins of chickpeas"') && $n->url === route('listings.mine', absolute: false));
    Notification::assertNothingSentTo($this->recipient);
    Notification::assertCount(1);
});

it('sends nothing when a reservation fails', function () {
    $this->actingAs($this->recipient)
        ->post(route('reservations.store', $this->listing), ['portions' => 5]);

    Notification::assertNothingSent();
});

it('tells the recipient when the donor confirms, with a link to the listing', function () {
    $reservation = notifiedReservation(ReservationStatus::Pending);

    $this->actingAs($this->donor)->patch(route('reservations.confirm', $reservation));

    Notification::assertSentTo($this->recipient, ReservationConfirmed::class,
        fn ($n) => $n->url === route('listings.show', $this->listing, absolute: false));
    Notification::assertNothingSentTo($this->donor);
    Notification::assertCount(1);
});

it('never puts the pickup address in the notification', function () {
    $reservation = notifiedReservation(ReservationStatus::Pending);

    $this->actingAs($this->donor)->patch(route('reservations.confirm', $reservation));

    Notification::assertSentTo($this->recipient, ReservationConfirmed::class,
        fn ($n) => ! str_contains($n->message, '10 Secret Street'));
});

it('tells the donor when the recipient cancels', function () {
    $reservation = notifiedReservation(ReservationStatus::Confirmed);

    $this->actingAs($this->recipient)->patch(route('reservations.cancel', $reservation));

    Notification::assertSentTo($this->donor, ReservationCancelled::class);
    Notification::assertNothingSentTo($this->recipient);
    Notification::assertCount(1);
});

it('tells the recipient when the donor cancels', function () {
    $reservation = notifiedReservation(ReservationStatus::Pending);

    $this->actingAs($this->donor)->patch(route('reservations.cancel', $reservation));

    Notification::assertSentTo($this->recipient, ReservationCancelled::class);
    Notification::assertNothingSentTo($this->donor);
    Notification::assertCount(1);
});

it('tells the recipient when the donor withdraws the listing', function () {
    notifiedReservation(ReservationStatus::Confirmed);

    $this->actingAs($this->donor)->patch(route('listings.withdraw', $this->listing));

    Notification::assertSentTo($this->recipient, ReservationCancelled::class);
    Notification::assertNothingSentTo($this->donor);
    Notification::assertCount(1);
});

it('sends nothing when the donor marks food as collected', function () {
    $reservation = notifiedReservation(ReservationStatus::Confirmed);

    $this->actingAs($this->donor)->patch(route('reservations.collect', $reservation));

    Notification::assertNothingSent();
});

it('tells the recipient once when the donor did not confirm in time, even if the job runs twice', function () {
    notifiedReservation(ReservationStatus::Pending);

    // The pickup window has just started.
    $this->travelTo(today()->addDay()->setTime(10, 0));
    runNotifyJob(new ExpireUnconfirmedReservations);
    runNotifyJob(new ExpireUnconfirmedReservations);

    Notification::assertSentToTimes($this->recipient, ReservationExpired::class, 1);
    Notification::assertNothingSentTo($this->donor);
    Notification::assertCount(1);
});

it('tells the recipient once about a no-show, even if the job runs twice', function () {
    notifiedReservation(ReservationStatus::Confirmed);

    // Just after the pickup window ended.
    $this->travelTo(today()->addDay()->setTime(12, 1));
    runNotifyJob(new MarkNoShows);
    runNotifyJob(new MarkNoShows);

    Notification::assertSentToTimes($this->recipient, ReservationNoShow::class, 1);
    Notification::assertNothingSentTo($this->donor);
    Notification::assertCount(1);
});

it('tells the donor once when a listing is taken down for its use-by date, even if the job runs twice', function () {
    notifiedReservation(ReservationStatus::Pending);
    notifiedReservation(ReservationStatus::Confirmed);

    // The day after the use-by date.
    $this->travelTo(today()->addDays(4)->setTime(9, 0));
    runNotifyJob(new ExpireUseByListings);
    runNotifyJob(new ExpireUseByListings);

    Notification::assertSentToTimes($this->donor, ListingTakenDown::class, 1);
    Notification::assertNotSentTo($this->donor, ReservationUseByExpired::class);
    Notification::assertCount(3);
});

it('tells the recipient once per reservation when the listing is taken down for its use-by date', function () {
    notifiedReservation(ReservationStatus::Pending);
    notifiedReservation(ReservationStatus::Confirmed);

    // The day after the use-by date, with the job run twice.
    $this->travelTo(today()->addDays(4)->setTime(9, 0));
    runNotifyJob(new ExpireUseByListings);
    runNotifyJob(new ExpireUseByListings);

    Notification::assertSentToTimes($this->recipient, ReservationUseByExpired::class, 2);
    // They aren't told "the donor didn't confirm", because that's not what happened.
    Notification::assertNotSentTo($this->recipient, ReservationExpired::class);
});

it('only uses in-app notifications, never email', function () {
    $reservation = notifiedReservation(ReservationStatus::Pending);

    expect((new ReservationConfirmed($reservation))->via($this->recipient))->toBe(['database'])
        ->and((new ListingTakenDown($this->listing))->via($this->donor))->toBe(['database']);
});

it('puts notifications on the queue', function () {
    $reservation = notifiedReservation(ReservationStatus::Pending);

    // Use the real notification sender with a fake queue, to see the queued job.
    Notification::swap(new ChannelManager(app()));
    Queue::fake();

    $this->actingAs($this->donor)->patch(route('reservations.confirm', $reservation));

    Queue::assertPushed(SendQueuedNotifications::class,
        fn ($job) => $job->notification instanceof ReservationConfirmed);
});
