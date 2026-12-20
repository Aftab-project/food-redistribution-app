<?php

namespace App\Modules\Reservations\Jobs;

use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Issue #9: the scheduler runs this every few minutes.
// It marks Confirmed reservations as NoShow once the pickup window has ended without the
// donor marking them Collected. ChangeReservationStatus puts the portions back on the listing.
// Running it twice changes nothing the second time, because it only looks at Confirmed ones,
// so the portions only go back once.
class MarkNoShows implements ShouldQueue
{
    // Queueable lets Laravel put this job on the database queue.
    use Queueable;

    public function handle(ChangeReservationStatus $changeStatus): void
    {
        // Confirmed reservations whose listing's pickup window has ended.
        $missed = Reservation::query()
            ->where('status', ReservationStatus::Confirmed->value)
            ->whereHas('listing', fn ($query) => $query->where('pickup_ends_at', '<', now()))
            ->get();

        foreach ($missed as $reservation) {
            try {
                $changeStatus->handle($reservation, ReservationStatus::NoShow);
            } catch (InvalidStatusChange) {
                // The donor marked it Collected at the same moment, so leave it.
            }
        }
    }
}
