<?php

namespace App\Modules\Moderation\Models;

use App\Models\User;
use App\Modules\Moderation\Enums\AuditAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// Issue #12: one entry in the audit log: who did what, to which item or user, and when.
// Entries are only ever added. This model refuses to change or delete one, and a
// database trigger (see the migration) refuses too, even for plain SQL.
class AuditLog extends Model
{
    // There's only a created_at column, no updated_at.
    public const UPDATED_AT = null;

    // Tell Laravel how to treat some of the saved values.
    protected function casts(): array
    {
        return [
            'action' => AuditAction::class,
            'details' => 'array',
            'created_at' => 'datetime',
        ];
    }

    // Stop my own code changing or deleting an entry by mistake.
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit log entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit log entries cannot be deleted.'));
    }

    // The moderator or admin who did it. Empty if their account has been deleted.
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    // The user it affected. Empty if there wasn't one, or their account has been deleted.
    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
