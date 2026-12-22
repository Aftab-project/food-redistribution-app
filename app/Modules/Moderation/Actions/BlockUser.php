<?php

namespace App\Modules\Moderation\Actions;

use App\Models\User;
use App\Modules\Moderation\Models\Block;

// Issue #12: one person blocks another. BlockPolicy has already checked they can.
class BlockUser
{
    // $from says where they blocked them from, e.g. "Listing: Tins of chickpeas".
    public function handle(User $blocker, User $blocked, string $from): void
    {
        // firstOrCreate means pressing Block twice still only saves one block.
        Block::query()->firstOrCreate(
            ['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id],
            ['blocked_from' => mb_strimwidth($from, 0, 120, '…')],
        );
    }
}
