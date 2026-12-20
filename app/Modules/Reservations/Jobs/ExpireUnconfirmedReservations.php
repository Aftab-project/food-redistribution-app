<?php

namespace App\Modules\Reservations\Jobs;

use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Exceptions\InvalidStatusChange;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

// Issue #9: the scheduler runs this every few minutes.
// It expires Pending reservations the donor still hasn't confirmed when the pickup window starts.
// Running it twice changes nothing the second time, because it only looks at Pending ones.
class ExpireUnconfirmedReservations implements ShouldQueue
{
    // Queueable lets Laravel put this job on the database queue.
    use Queueable;

    public function handle(ChangeReservationStatus $changeStatus): void
    {
        // Pending reservations whose listing's pickup window has already started.
        $late = Reservation::query()
            ->where('status', ReservationStatus::Pending->value)
            ->whereHas('listing', fn ($query) => $query->where('pickup_starts_at', '<=', now()))
            ->get();

        foreach ($late as $reservation) {
            try {
                $changeStatus->handle($reservation, ReservationStatus::Expired);
            } catch (InvalidStatusChange) {
                // The donor confirmed or someone cancelled at the same moment, so leave it.
            }
        }
    }
}
