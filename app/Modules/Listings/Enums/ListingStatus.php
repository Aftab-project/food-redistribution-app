<?php

namespace App\Modules\Listings\Enums;

// Issue #6: whether a listing is still up. The value is what is saved in listings.status.
enum ListingStatus: string
{
    // The listing is up and others can see it.
    case Active = 'active';

    // The donor took it down. Only the donor can still see it.
    case Withdrawn = 'withdrawn';

    // Issue #12: a moderator took it down after it was reported. Only the donor can still see it.
    case Removed = 'removed';

    // The pickup window has ended, so nobody can collect it any more. Set by EndFinishedListings.
    // Only the donor can still see it.
    case Ended = 'ended';

    // The name shown on the "My listings" page.
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Withdrawn => 'Withdrawn',
            self::Removed => 'Removed by a moderator',
            self::Ended => 'Ended',
        };
    }
}
