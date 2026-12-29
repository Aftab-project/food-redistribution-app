<?php

namespace App\Modules\Listings\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Block;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;

// Issue #6: who can do what with a listing.
// $user is the logged-in person, $listing is the listing they're acting on.
class ListingPolicy
{
    // Can this person post a new listing?
    // canPostListings() is on the User model: individuals can, food businesses only
    // once they've added their registration number, moderators and admins can't.
    // Issue #12: a suspended person can't post.
    public function create(User $user): bool
    {
        return $user->canPostListings() && ! $user->isSuspended();
    }

    // Can this person open the listing's page?
    public function view(User $user, Listing $listing): bool
    {
        // The donor can always see their own listing.
        if ($listing->isOwnedBy($user)) {
            return true;
        }

        // Anyone else only if it's still up, not past its use-by date and the pickup window hasn't ended.
        // Issue #12: and not if either of them has blocked the other, or the donor is suspended.
        return $listing->isActive()
            && ! $listing->isPastUseBy()
            && ! $listing->hasPickupEnded()
            && ! Block::between($user, $listing->user_id)
            && ! $listing->donor->isSuspended();
    }

    // Can this person edit the listing? Only the donor, and only while it's still up.
    public function update(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && $listing->isActive();
    }

    // Can this person withdraw (take down) the listing? Same rule as editing.
    public function withdraw(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user) && $listing->isActive();
    }

    // Can this person see the exact pickup address?
    // Issue #8: the donor, or someone whose reservation on this listing is Confirmed.
    public function viewAddress(User $user, Listing $listing): bool
    {
        return $listing->isOwnedBy($user)
            || Reservation::query()
                ->where('listing_id', $listing->id)
                ->where('user_id', $user->id)
                ->where('status', ReservationStatus::Confirmed->value)
                ->exists();
    }
}
