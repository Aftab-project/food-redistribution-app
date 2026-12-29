<?php

namespace App\Modules\Listings\Jobs;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

// The scheduler runs this every few minutes.
// It marks active listings as Ended once their pickup window has ended, and expires any
// Pending reservations on them. Confirmed ones are left for MarkNoShows, which marks them NoShow.
// Running it twice changes nothing the second time, because it only looks at active listings.
class EndFinishedListings implements ShouldQueue
{
    // Queueable lets Laravel put this job on the database queue.
    use Queueable;

    public function handle(ChangeReservationStatus $changeStatus): void
    {
        // Active listings whose pickup window ended before now.
        $listings = Listing::query()
            ->where('status', ListingStatus::Active->value)
            ->where('pickup_ends_at', '<', now())
            ->get();

        foreach ($listings as $listing) {
            // Do each listing in one transaction, so it either all happens or none of it does.
            DB::transaction(function () use ($listing, $changeStatus) {
                // First expire the reservations still waiting for the donor to confirm, through
                // the usual state rules. This happens while the listing is still active, so the
                // recipient is told the donor didn't confirm in time (not the use-by message).
                $pending = Reservation::query()
                    ->where('listing_id', $listing->id)
                    ->where('status', ReservationStatus::Pending->value)
                    ->get();

                foreach ($pending as $reservation) {
                    try {
                        $changeStatus->handle($reservation, ReservationStatus::Expired);
                    } catch (InvalidStatusChange) {
                        // Someone changed it at the same moment, so there's nothing left to do.
                    }
                }

                // Then mark the listing as Ended, so only the donor can still see it.
                $listing->status = ListingStatus::Ended;
                $listing->save();
            });
        }
    }
}
