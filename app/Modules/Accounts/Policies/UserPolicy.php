<?php

namespace App\Modules\Accounts\Policies;

use App\Models\User;

/**
 * Who can do what with a user account. $user is the logged-in user, $account is the account being acted on.
 */
// Each function answers one question with yes (true) or no (false).
class UserPolicy
{
    /**
     * Only admins can see the list of users.
     */
    public function viewAny(User $user): bool
    {
        // Yes only if the logged-in person is an admin.
        return $user->isAdmin();
    }

    /**
     * Only admins can change a role, and not their own (so the last admin can't lock themselves out).
     */
    public function changeRole(User $user, User $account): bool
    {
        // Yes only if they're an admin AND the account isn't their own.
        return $user->isAdmin() && ! $user->is($account);
    }

    // Issue #12: only admins can lift a suspension, and only for someone who is suspended.
    public function liftSuspension(User $user, User $account): bool
    {
        return $user->isAdmin() && $account->isSuspended();
    }

    /**
     * Food business users can edit their own business profile.
     */
    public function updateBusinessProfile(User $user, User $account): bool
    {
        // Yes only if it's their own account AND they're a food business.
        return $user->is($account) && $account->isFoodBusiness();
    }

    /**
     * Users can only export their own data.
     */
    public function export(User $user, User $account): bool
    {
        // Yes only if it's their own account.
        return $user->is($account);
    }

    /**
     * Users can only delete their own account.
     */
    public function delete(User $user, User $account): bool
    {
        // Yes only if it's their own account.
        return $user->is($account);
    }

    // Can this person see, save or withdraw this allergy profile?
    // Only if it's their own. Nobody else can see someone's allergies,
    // not even moderators or admins.
    public function manageAllergyProfile(User $user, User $account): bool
    {
        return $user->is($account);
    }
}
