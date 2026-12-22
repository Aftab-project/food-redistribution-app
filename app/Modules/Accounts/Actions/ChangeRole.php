<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Moderation\Actions\RecordAudit;
use App\Modules\Moderation\Enums\AuditAction;
use Illuminate\Support\Facades\DB;

// This file changes someone's role, for example from individual to moderator.
// Only an admin can do this, from the "Manage users" page.
// Issue #12: every change is recorded in the audit log.
class ChangeRole
{
    public function __construct(private RecordAudit $audit) {}

    /**
     * Give a user a new role. Only called after the policy has checked the actor is an admin.
     */
    // $account is the person whose role is changing, $role is the new role,
    // and $admin is the admin making the change.
    public function handle(User $account, Role $role, User $admin): void
    {
        // Issue #12: note the old role for the audit log.
        $from = $account->role;

        // Save the role and the audit entry together, so one never happens without the other.
        DB::transaction(function () use ($account, $role, $admin, $from) {
            // Set the new role on their account.
            $account->role = $role;

            // Save it to the database.
            $account->save();

            // Issue #12: record who changed whose role, from what to what.
            $this->audit->handle($admin, AuditAction::RoleChanged, null, $account, [
                'from' => $from->label(),
                'to' => $role->label(),
            ]);
        });
    }
}
