<?php

namespace App\Modules\Moderation\Enums;

// Issue #12: the things moderators and admins can do, as saved in audit_logs.action.
enum AuditAction: string
{
    // Issue #4: an admin changed someone's role.
    case RoleChanged = 'role_changed';

    // A moderator dismissed the reports about an item.
    case ReportsDismissed = 'reports_dismissed';

    // A moderator removed a reported item.
    case ListingWithdrawn = 'listing_withdrawn';
    case PhotoDeleted = 'photo_deleted';
    case RequestClosed = 'request_closed';

    // A moderator suspended the person who posted a reported item.
    case UserSuspended = 'user_suspended';

    // The words shown on the audit log page.
    public function label(): string
    {
        return match ($this) {
            self::RoleChanged => 'Changed role',
            self::ReportsDismissed => 'Dismissed reports',
            self::ListingWithdrawn => 'Withdrew listing',
            self::PhotoDeleted => 'Deleted photo',
            self::RequestClosed => 'Closed request',
            self::UserSuspended => 'Suspended user',
        };
    }
}
