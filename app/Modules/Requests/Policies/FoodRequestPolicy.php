<?php

namespace App\Modules\Requests\Policies;

use App\Models\User;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Models\FoodRequest;

// Issue #11: who can do what with a request on the board.
// $user is the logged-in person, $foodRequest is the request they're acting on.
class FoodRequestPolicy
{
    // Anyone logged in can post a request (the routes already need a login).
    // Issue #12: but not if they're suspended.
    public function create(User $user): bool
    {
        return ! $user->isSuspended();
    }

    // Issue #12: can this person see this request (to report it or block the person who asked)?
    // The person who asked always can. Anyone else only while it's open, not if either
    // of them has blocked the other, and not while the person who asked is suspended.
    public function view(User $user, FoodRequest $foodRequest): bool
    {
        if ($foodRequest->isOwnedBy($user)) {
            return true;
        }

        return $foodRequest->isOpen()
            && ! Block::between($user, $foodRequest->user_id)
            && ! $foodRequest->requester->isSuspended();
    }

    // Only the person who asked can close it, and only while it's open.
    public function close(User $user, FoodRequest $foodRequest): bool
    {
        return $foodRequest->isOwnedBy($user) && $foodRequest->isOpen();
    }

    // Only the person who asked can delete it.
    public function delete(User $user, FoodRequest $foodRequest): bool
    {
        return $foodRequest->isOwnedBy($user);
    }
}
