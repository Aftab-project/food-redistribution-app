<?php

namespace App\Modules\Moderation\Enums;

// Issue #12: where a report is up to. The value is what is saved in reports.status.
enum ReportStatus: string
{
    // Waiting in the moderation queue.
    case Open = 'open';

    // A moderator looked at it and decided nothing needed doing.
    case Dismissed = 'dismissed';

    // A moderator removed the item or suspended the person who posted it.
    case Actioned = 'actioned';
}
