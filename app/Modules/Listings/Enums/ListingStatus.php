<?php

namespace App\Modules\Listings\Enums;

// Issue #6: whether a listing is still up. The value is what is saved in listings.status.
enum ListingStatus: string
{
    // The listing is up and others can see it.
    case Active = 'active';

    // The donor took it down. Only the donor can still see it.
    case Withdrawn = 'withdrawn';

    // The name shown on the "My listings" page.
    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Withdrawn => 'Withdrawn',
        };
    }
}
