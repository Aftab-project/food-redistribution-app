<?php

namespace App\Modules\Reservations\Notifications;

use App\Modules\Reservations\Models\Reservation;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the recipient when the donor confirms their reservation.
// It links to the listing, where they can now see the pickup address.
// The address itself is never put in the notification.
class ReservationConfirmed extends InAppNotification
{
    public function __construct(Reservation $reservation)
    {
        parent::__construct(
            "Your reservation of \"{$reservation->listing->title}\" has been confirmed. Open the listing to see the pickup address.",
            route('listings.show', $reservation->listing_id, absolute: false),
        );
    }
}
