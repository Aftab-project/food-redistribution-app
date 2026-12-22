<?php

namespace App\Modules\Moderation\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Issue #12: one person blocking another. A block works both ways: neither person sees
// the other's listings or requests, neither can reserve from the other, and neither gets
// request-match notifications about the other.
// There's no form that fills these in: the ids always come from my code (see BlockUser).
#[Fillable(['blocker_id', 'blocked_id', 'blocked_from'])]
class Block extends Model
{
    // There's only a created_at column, no updated_at.
    public const UPDATED_AT = null;

    // Tell Laravel how to treat some of the saved values.
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    // The person who blocked.
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    // The person who was blocked.
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }

    // The ids of everyone this person has blocked, or who has blocked them.
    // Search, the Requests board and request matching leave these people out.
    public static function idsHiddenFrom(User $user): array
    {
        return self::query()
            ->where('blocker_id', $user->id)
            ->pluck('blocked_id')
            ->merge(self::query()->where('blocked_id', $user->id)->pluck('blocker_id'))
            ->unique()
            ->values()
            ->all();
    }

    // Is there a block between these two people, either way round? Yes or no.
    public static function between(User $one, int $otherId): bool
    {
        return self::query()
            ->where(fn ($query) => $query->where('blocker_id', $one->id)->where('blocked_id', $otherId))
            ->orWhere(fn ($query) => $query->where('blocker_id', $otherId)->where('blocked_id', $one->id))
            ->exists();
    }
}
