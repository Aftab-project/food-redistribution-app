<?php

namespace App\Modules\Listings\Enums;

// Issue #6: the donor must pick one of these three allergen options for every listing.
enum AllergenStatus: string
{
    // The food contains one or more of the 14 allergen groups (they tick which ones).
    case Contains = 'contains';

    // The donor says it contains none of the 14 groups.
    case None = 'none';

    // The donor doesn't know. A clear warning is shown wherever the listing appears.
    case Unknown = 'unknown';

    // The wording next to each option on the form.
    public function label(): string
    {
        return match ($this) {
            self::Contains => 'It contains some of the 14 allergens',
            self::None => 'It contains none of the 14 allergens',
            self::Unknown => 'I don\'t know which allergens it contains',
        };
    }
}
