<?php

namespace App\Modules\Moderation\Notifications;

use App\Support\Notifications\InAppNotification;

// Issue #12: sent to the owner when a moderator removes their listing or request.
// It says why, using the reasons people gave when they reported it.
class ItemRemovedByModerator extends InAppNotification
{
    // $type is "listing" or "request", $title is its title, $reasons are the report
    // reasons (e.g. ["Unsafe food", "Spam"]) and $url is where the link goes.
    public function __construct(string $type, string $title, array $reasons, string $url)
    {
        parent::__construct(
            "A moderator removed your {$type} \"{$title}\" because it was reported for: ".implode(', ', $reasons).'.',
            $url,
        );
    }
}
