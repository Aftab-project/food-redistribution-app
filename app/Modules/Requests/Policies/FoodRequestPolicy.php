<?php

namespace App\Modules\Requests\Policies;

use App\Models\User;
use App\Modules\Requests\Models\FoodRequest;

// Issue #11: who can do what with a request on the board.
// $user is the logged-in person, $foodRequest is the request they're acting on.
class FoodRequestPolicy
{
    // Anyone logged in can post a request (the routes already need a login).
    public function create(User $user): bool
    {
        return true;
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
