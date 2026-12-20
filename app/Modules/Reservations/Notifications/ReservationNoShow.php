<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the recipient when their reservation is marked as not collected,
// because the pickup window ended without the food being picked up.
class ReservationNoShow extends InAppNotification
{
    public function __construct(Reservation $reservation)
    {
        parent::__construct(
            "Your reservation of \"{$reservation->listing->title}\" was not collected in the pickup window, so it has been cancelled.",
            route('reservations.index', absolute: false),
        );
    }
}
