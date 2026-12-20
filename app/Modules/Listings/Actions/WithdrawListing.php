<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;

// Issue #6: this file takes a listing down.
// I don't delete it, so the donor still sees it on "My listings" (and later
// reservations can still point to it). Others can no longer see it.
class WithdrawListing
{
    public function handle(Listing $listing): void
    {
        // Mark it as withdrawn and save.
        $listing->status = ListingStatus::Withdrawn;
        $listing->save();
    }
}
