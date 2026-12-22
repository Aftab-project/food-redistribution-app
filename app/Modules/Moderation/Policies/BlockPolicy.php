<?php

namespace App\Modules\Moderation\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Database\Eloquent\Model;

// Issue #12: who can block and unblock. $user is the logged-in person.
// People are blocked from something they can see (a listing, a request, or a reservation
// on their own food), so the page never needs to show anyone's name or id.
class BlockPolicy
{
    // Can this person block whoever is behind this item?
    public function create(User $user, Model $item): bool
    {
        return match (true) {
            // The donor of a listing they can see, but not their own.
            $item instanceof Listing => ! $item->isOwnedBy($user) && $user->can('view', $item),
            // The person who asked for a request they can see, but not their own.
            $item instanceof FoodRequest => ! $item->isOwnedBy($user) && $user->can('view', $item),
            // The recipient of a reservation on their own food.
            $item instanceof Reservation => $item->isDonor($user) && ! $item->isRecipient($user),
            default => false,
        };
    }

    // Can this person undo this block? Only the person who made it.
    public function delete(User $user, Block $block): bool
    {
        return $block->blocker_id === $user->id;
    }
}
