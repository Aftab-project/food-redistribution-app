<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Support\Facades\DB;

// Issue #6: this file takes a listing down.
// I don't delete it, so the donor still sees it on "My listings" (and later
// reservations can still point to it). Others can no longer see it.
class WithdrawListing
{
    // Issue #8: I need the action that changes a reservation's state, to cancel them.
    public function __construct(private ChangeReservationStatus $changeStatus) {}

    public function handle(Listing $listing): void
    {
        // Issue #8: do it all in one transaction, so it either all happens or none of it does.
        DB::transaction(function () use ($listing) {
            // Mark it as withdrawn and save.
            $listing->status = ListingStatus::Withdrawn;
            $listing->save();

            // Issue #8: find the reservations that are still waiting or confirmed.
            $open = Reservation::query()
                ->where('listing_id', $listing->id)
                ->whereIn('status', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
                ->get();

            // Cancel each one through the usual state rules.
            foreach ($open as $reservation) {
                try {
                    $this->changeStatus->handle($reservation, ReservationStatus::Cancelled);
                } catch (InvalidStatusChange) {
                    // The recipient changed it at the same moment (e.g. cancelled it themselves),
                    // so there's nothing left for me to do with this one.
                }
            }
        });
    }
}
