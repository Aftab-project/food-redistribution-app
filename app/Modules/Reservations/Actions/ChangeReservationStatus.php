<?php

namespace App\Modules\Reservations\Actions;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\DB;

// Issue #8: moves a reservation to a new state (confirm, collect, cancel, and later
// no-show and expire from the scheduler in #9). Every change goes through here.
class ChangeReservationStatus
{
    public function handle(Reservation $reservation, ReservationStatus $next): void
    {
        $current = $reservation->status;

        // Check the change is allowed. The rules are in ReservationStatus::allowedNext().
        if (! $current->canChangeTo($next)) {
            throw new InvalidStatusChange($current, $next);
        }

        DB::transaction(function () use ($reservation, $current, $next) {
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
                Listing::query()
                    ->whereKey($reservation->listing_id)
                    ->where('status', ListingStatus::Active->value)
                    ->increment('portions', $reservation->portions);
            }
        });

        // Load the new state into the object I was given.
        $reservation->refresh();
    }
}
