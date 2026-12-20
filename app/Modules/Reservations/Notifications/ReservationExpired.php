<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the recipient when their reservation expires because
// the donor didn't confirm it before the pickup window started.
class ReservationExpired extends InAppNotification
{
    public function __construct(Reservation $reservation)
    {
        parent::__construct(
            "Your reservation of \"{$reservation->listing->title}\" has expired, because the donor didn't confirm it before the pickup time.",
            route('reservations.index', absolute: false),
        );
    }
}
