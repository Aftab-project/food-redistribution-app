<?php

namespace App\Modules\Moderation\Policies;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Database\Eloquent\Model;

// Issue #12: who can report items, and who can use the moderation queue.
// $user is the logged-in person.
class ReportPolicy
{
    // Can this person report this listing, photo or request?
    // Not if they're suspended, not their own item, and only items they're allowed to see.
    public function create(User $user, Model $item): bool
    {
        if ($user->isSuspended()) {
            return false;
        }

        // Nobody reports their own things.
        $owner = Report::ownerOf($item);
        if ($owner === null || $owner->is($user)) {
            return false;
        }

        return match (true) {
            // A listing or photo: only if ListingPolicy::view lets them see the listing.
            $item instanceof Listing => $user->can('view', $item),
            $item instanceof ListingPhoto => $user->can('view', $item->listing),
            // A request: only if FoodRequestPolicy::view lets them see it.
            $item instanceof FoodRequest => $user->can('view', $item),
            default => false,
        };
    }

    // Can this person open the moderation queue? Only moderators and admins.
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    // Can this person dismiss the reports about this item? Moderators and admins, while it's open.
    public function dismiss(User $user, Report $report): bool
    {
        return $user->isStaff() && $report->isOpen();
    }

    // Can this person remove the reported item? Moderators and admins, while the report is
    // open and the item is still there and still up.
    public function remove(User $user, Report $report): bool
    {
        if (! $user->isStaff() || ! $report->isOpen()) {
            return false;
        }

        $item = $report->reportable;

        return match (true) {
            $item instanceof Listing => $item->isActive(),
            $item instanceof FoodRequest => $item->isOpen(),
            $item instanceof ListingPhoto => true,
            // The owner deleted it already.
            default => false,
        };
    }

    // Can this person suspend whoever posted the reported item? Moderators and admins,
    // while the report is open, but never themselves, another moderator or an admin,
    // or someone who's already suspended.
    public function suspend(User $user, Report $report): bool
    {
        $owner = $report->itemOwner();

        return $user->isStaff()
            && $report->isOpen()
            && $owner !== null
            && ! $owner->is($user)
            && ! $owner->isStaff()
            && ! $owner->isSuspended();
    }
}
