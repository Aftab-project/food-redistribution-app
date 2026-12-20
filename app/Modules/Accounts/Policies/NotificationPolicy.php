<?php

namespace App\Modules\Accounts\Policies;

use App\Models\User;
use Illuminate\Notifications\DatabaseNotification;

// Issue #10: the permission rules for in-app notifications.
// People can only ever open or mark their own notifications.
class NotificationPolicy
{
    // Can this person open or mark this notification as read? Only if it's theirs.
    public function update(User $user, DatabaseNotification $notification): bool
    {
        return $notification->notifiable_type === $user->getMorphClass()
            && (int) $notification->notifiable_id === $user->id;
    }
}
