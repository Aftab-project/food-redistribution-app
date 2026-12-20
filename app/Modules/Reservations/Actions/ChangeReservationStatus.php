<?php

namespace App\Modules\Reservations\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Notifications\ReservationCancelled;
use App\Modules\Reservations\Notifications\ReservationConfirmed;
use App\Modules\Reservations\Notifications\ReservationExpired;
use App\Modules\Reservations\Notifications\ReservationNoShow;
use App\Modules\Reservations\Notifications\ReservationUseByExpired;
use Illuminate\Support\Facades\DB;

// Issue #8: moves a reservation to a new state (confirm, collect, cancel, and later
// no-show and expire from the scheduler in #9). Every change goes through here.
// Issue #10: it also sends the in-app notification for each change, so they're all in one place.
class ChangeReservationStatus
{
    // $by is the person who made the change, if a person did. It's only used to work out
    // who to tell about a cancel. The scheduler and WithdrawListing leave it empty.
    public function handle(Reservation $reservation, ReservationStatus $next, ?User $by = null): void
    {
        $current = $reservation->status;

        // Check the change is allowed. The rules are in ReservationStatus::allowedNext().
        if (! $current->canChangeTo($next)) {
            throw new InvalidStatusChange($current, $next);
        }

        // Issue #10: did an expiry put the portions back? Set inside the transaction below.
        $returnedOnExpiry = false;

        DB::transaction(function () use ($reservation, $current, $next, &$returnedOnExpiry) {
            // Only change it if it's still in the state I checked. If someone else changed it
            // a moment ago (e.g. both sides pressed Cancel), $changed is 0, so the portions
            // can't be put back twice.
            $changed = Reservation::query()
                ->whereKey($reservation->id)
                ->where('status', $current->value)
                ->update(['status' => $next->value, 'updated_at' => now()]);

            if ($changed === 0) {
                throw new InvalidStatusChange($current, $next);
            }

            // On a cancel or no-show, put the portions back on the listing.
            if ($next->returnsPortions()) {
                Listing::query()->whereKey($reservation->listing_id)->increment('portions', $reservation->portions);
            }

            // Issue #9: on expiry, put the portions back only if the listing is still active.
            // A listing taken down for its use-by date is already withdrawn, so nothing goes back.
            if ($next === ReservationStatus::Expired) {
                $returnedOnExpiry = Listing::query()
                    ->whereKey($reservation->listing_id)
                    ->where('status', ListingStatus::Active->value)
                    ->increment('portions', $reservation->portions) > 0;
            }
        });

        // Load the new state into the object I was given.
        $reservation->refresh();

        // Issue #10: tell the right person. This only runs if the change above worked,
        // so a job that runs twice can't send the same notification twice.
        $this->notify($reservation, $current, $next, $by, $returnedOnExpiry);
    }

    // Issue #10: send the in-app notification for this change, if there is one.
    private function notify(Reservation $reservation, ReservationStatus $from, ReservationStatus $to, ?User $by, bool $returnedOnExpiry): void
    {
        $recipient = $reservation->recipient;
        $donor = $reservation->listing->donor;

        // The donor confirmed: tell the recipient, with a link to the pickup address.
        if ($to === ReservationStatus::Confirmed) {
            $recipient->notify(new ReservationConfirmed($reservation));
        }

        // A cancel goes to the other person. If the recipient cancelled, tell the donor.
        // Otherwise (the donor cancelled or took the listing down), tell the recipient.
        if ($to === ReservationStatus::Cancelled) {
            if ($by !== null && $reservation->isRecipient($by)) {
                $donor->notify(new ReservationCancelled($reservation, toDonor: true));
            } else {
                $recipient->notify(new ReservationCancelled($reservation, toDonor: false));
            }
        }

        // The recipient didn't turn up: tell them.
        if ($to === ReservationStatus::NoShow) {
            $recipient->notify(new ReservationNoShow($reservation));
        }

        // A Pending reservation expired on a listing that's still active, so the donor
        // didn't confirm in time: tell the recipient.
        if ($to === ReservationStatus::Expired && $from === ReservationStatus::Pending && $returnedOnExpiry) {
            $recipient->notify(new ReservationExpired($reservation));
        }

        // When a listing is taken down for its use-by date it's already withdrawn, so
        // $returnedOnExpiry is false: tell the recipient why their reservation expired.
        // (The donor gets ListingTakenDown from ExpireUseByListings.)
        if ($to === ReservationStatus::Expired && ! $returnedOnExpiry) {
            $recipient->notify(new ReservationUseByExpired($reservation));
        }
    }
}
