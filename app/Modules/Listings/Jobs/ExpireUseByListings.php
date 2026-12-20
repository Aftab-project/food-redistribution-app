<?php

namespace App\Modules\Listings\Jobs;

use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingTakenDown;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

// Issue #9: the scheduler runs this every few minutes.
// It takes down listings whose use-by date has passed, and expires their
// Pending and Confirmed reservations. Running it twice changes nothing the second time,
// because it only looks at listings that are still active.
class ExpireUseByListings implements ShouldQueue
{
    // Queueable lets Laravel put this job on the database queue.
    use Queueable;

    public function handle(ChangeReservationStatus $changeStatus): void
    {
        // Active use-by listings from before today. The use-by day itself still counts as OK,
        // the same rule as Listing::isPastUseBy().
        $listings = Listing::query()
            ->where('status', ListingStatus::Active->value)
            ->where('date_type', DateType::UseBy->value)
            ->whereDate('food_date', '<', today())
            ->get();

        foreach ($listings as $listing) {
            // Do each listing in one transaction, so it either all happens or none of it does.
            DB::transaction(function () use ($listing, $changeStatus) {
                // Mark it as withdrawn, so nobody can see or reserve it.
                $listing->status = ListingStatus::Withdrawn;
                $listing->save();

                // Find the reservations that are still waiting or confirmed.
                $open = Reservation::query()
                    ->where('listing_id', $listing->id)
                    ->whereIn('status', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
                    ->get();

                // Expire each one through the usual state rules.
                foreach ($open as $reservation) {
                    try {
                        $changeStatus->handle($reservation, ReservationStatus::Expired);
                    } catch (InvalidStatusChange) {
                        // Someone changed it at the same moment, so there's nothing left to do.
                    }
                }

                // Issue #10: tell the donor. The listing is only picked up while it's active,
                // so a second run of this job won't send this again. It's queued once the
                // transaction has saved.
                $listing->donor->notify(new ListingTakenDown($listing));
            });
        }
    }
}
