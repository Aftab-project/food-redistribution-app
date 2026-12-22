<?php

namespace App\Modules\Moderation\Policies;

use App\Models\User;

// Issue #12: who can see the audit log. Only admins. Nobody can change or delete
// an entry, so there are no "update" or "delete" rules: Laravel says no to anything
// a policy doesn't have.
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
