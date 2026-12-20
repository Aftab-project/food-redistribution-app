<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the other person when a reservation is cancelled.
// $toDonor says who it's for, so the message and link fit them.
class ReservationCancelled extends InAppNotification
{
    public function __construct(Reservation $reservation, bool $toDonor)
    {
        $title = $reservation->listing->title;

        if ($toDonor) {
            // The recipient cancelled, so tell the donor the portions are back.
            parent::__construct(
                "A reservation of \"{$title}\" has been cancelled. The portions are back on your listing.",
                route('listings.mine', absolute: false),
            );
        } else {
            // The donor cancelled (or took the listing down), so tell the recipient.
            parent::__construct(
                "Your reservation of \"{$title}\" has been cancelled.",
                route('reservations.index', absolute: false),
            );
        }
    }
}
