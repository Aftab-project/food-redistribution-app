<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the recipient when their reservation expires because
// the listing was taken down for its use-by date.
class ReservationUseByExpired extends InAppNotification
{
    public function __construct(Reservation $reservation)
    {
        parent::__construct(
            "Your reservation of \"{$reservation->listing->title}\" has expired, because the food's use-by date has passed.",
            route('reservations.index', absolute: false),
        );
    }
}
