<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the donor when someone reserves their food.
// It links to "My listings", where they can confirm or cancel it.
class ReservationMade extends InAppNotification
{
    public function __construct(Reservation $reservation)
    {
        // "portion" or "portions", depending on the number.
        $portions = $reservation->portions.' '.($reservation->portions === 1 ? 'portion' : 'portions');

        parent::__construct(
            "Someone has reserved {$portions} of \"{$reservation->listing->title}\". Please confirm or cancel it.",
            route('listings.mine', absolute: false),
        );
    }
}
