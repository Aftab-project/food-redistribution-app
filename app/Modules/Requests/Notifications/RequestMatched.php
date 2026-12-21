<?php

namespace App\Modules\Requests\Notifications;

use App\Modules\Listings\Models\Listing;
use App\Modules\Requests\Models\FoodRequest;
use App\Support\Notifications\InAppNotification;

// Issue #11: sent to someone when a new listing matches their request, with a link to it.
class RequestMatched extends InAppNotification
{
    public function __construct(FoodRequest $request, Listing $listing)
    {
        parent::__construct(
            "New food near you matches your request \"{$request->title}\": \"{$listing->title}\".",
            route('listings.show', $listing, absolute: false),
        );
    }
}
