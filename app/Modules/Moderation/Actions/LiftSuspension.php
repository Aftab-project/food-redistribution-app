<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Enums\AuditAction;
use Illuminate\Support\Facades\DB;

// Issue #12: an admin lifts someone's suspension. They can log in again, and their
// active listings and open requests show again straight away, because the hiding only
// looks at suspended_at. Reservations that were cancelled when they were suspended stay cancelled.
class LiftSuspension
{
    public function __construct(private RecordAudit $audit) {}

    public function handle(User $account, User $admin): void
    {
        // Save the change and the audit entry together.
        DB::transaction(function () use ($account, $admin) {
            $account->suspended_at = null;
            $account->save();

            $this->audit->handle($admin, AuditAction::SuspensionLifted, null, $account);
        });
    }
}
