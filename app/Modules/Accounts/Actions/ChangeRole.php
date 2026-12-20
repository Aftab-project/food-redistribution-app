<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

// This file changes someone's role, for example from individual to moderator.
// Only an admin can do this, from the "Manage users" page.
class ChangeRole
{
    /**
     * Give a user a new role. Only called after the policy has checked the actor is an admin.
     */
    // $account is the person whose role is changing, and $role is the new role.
    public function handle(User $account, Role $role): void
    {
        // Set the new role on their account.
        $account->role = $role;

        // Save it to the database.
        $account->save();
    }
}
