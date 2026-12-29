<?php

namespace App\Modules\Reservations\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Block;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;

// Issue #8: who can do what with a reservation.
// $user is the logged-in person. The state rules come from ReservationStatus::canChangeTo().
class ReservationPolicy
{
    // Can this person reserve portions of this listing?
    // Not their own listing, not a withdrawn one, not use-by food past its date,
    // not after the pickup window has ended, and only while some portions are left.
    // Issue #12: not if they or the donor are suspended, or if either of them has blocked the other.
    public function create(User $user, Listing $listing): bool
    {
        return ! $listing->isOwnedBy($user)
            && $listing->isActive()
            && ! $listing->isPastUseBy()
            && ! $listing->hasPickupEnded()
            && $listing->portions > 0
            && ! $user->isSuspended()
            && ! $listing->donor->isSuspended()
            && ! Block::between($user, $listing->user_id);
    }

    // Can this person confirm it? Only the donor, and only while it's Pending.
    public function confirm(User $user, Reservation $reservation): bool
    {
        return $reservation->isDonor($user)
            && $reservation->status->canChangeTo(ReservationStatus::Confirmed);
    }

    // Can this person mark it as collected? Only the donor, and only once it's Confirmed.
    public function collect(User $user, Reservation $reservation): bool
    {
        return $reservation->isDonor($user)
            && $reservation->status->canChangeTo(ReservationStatus::Collected);
    }

    // Can this person cancel it? The recipient or the donor, before it's collected.
    public function cancel(User $user, Reservation $reservation): bool
    {
        return ($reservation->isRecipient($user) || $reservation->isDonor($user))
            && $reservation->status->canChangeTo(ReservationStatus::Cancelled);
    }
}
