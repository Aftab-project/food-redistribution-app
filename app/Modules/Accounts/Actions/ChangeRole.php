<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;

class ChangeRole
{
    /**
     * Give a user a new role. Only called after the policy has checked the actor is an admin.
     */
    public function handle(User $account, Role $role): void
    {
        $account->role = $role;
        $account->save();
    }
}
