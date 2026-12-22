<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

// Issue #12: adds one entry to the audit log. Every moderator and admin action calls this,
// inside the same transaction as the action, so the action and its entry are saved together.
class RecordAudit
{
    // $actor did $action to $item (if any), affecting $target (if any).
    // $details holds a few extra facts. Never put names or emails in it, because
    // entries are kept after an account is deleted.
    public function handle(User $actor, AuditAction $action, ?Model $item, ?User $target, array $details = []): AuditLog
    {
        $entry = new AuditLog;
        $entry->actor_id = $actor->id;
        $entry->action = $action;
        // getMorphClass() gives the short name, e.g. "listing" (see Report::TYPES).
        $entry->subject_type = $item?->getMorphClass();
        $entry->subject_id = $item?->getKey();
        $entry->target_user_id = $target?->id;
        $entry->details = $details;
        $entry->created_at = now();
        $entry->save();

        return $entry;
    }
}
