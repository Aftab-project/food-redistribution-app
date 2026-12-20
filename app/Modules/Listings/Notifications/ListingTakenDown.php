<?php

namespace App\Modules\Listings\Notifications;

use App\Modules\Listings\Models\Listing;
use App\Support\Notifications\InAppNotification;

// Issue #10: sent to the donor when the scheduler takes their listing down
// because its use-by date has passed.
class ListingTakenDown extends InAppNotification
{
    public function __construct(Listing $listing)
    {
        parent::__construct(
            "\"{$listing->title}\" has been taken down because its use-by date has passed.",
            route('listings.mine', absolute: false),
        );
    }
}
