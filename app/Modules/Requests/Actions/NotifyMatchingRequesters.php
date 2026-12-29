<?php

namespace App\Modules\Requests\Actions;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Requests\Notifications\RequestMatched;
use Illuminate\Support\Facades\DB;

// Issue #11: when a new listing is created, find the open requests it matches and tell
// each requester. A request matches when:
//   1. the listing is inside the request's radius (PostGIS ST_DWithin)
//   2. every word of the request's title is in the listing's title or description
//      (ignoring case and short common words, see FoodRequest::keywords)
//   3. the listing has every dietary tag the request asked for
// The donor is never told about their own listing, and nobody is told twice.
// Issue #12: nobody is told about a listing from someone they've blocked, or who has blocked them.
class NotifyMatchingRequesters
{
    public function handle(Listing $listing): void
    {
        // Nobody is told about a listing whose pickup window has ended, because they couldn't collect it.
        if ($listing->hasPickupEnded()) {
            return;
        }

        // Step 1: open requests from other people whose radius reaches the listing.
        // Each request has its own radius, so the distance is radius_km * 1000 metres.
        $nearby = FoodRequest::query()
            ->where('status', FoodRequestStatus::Open->value)
            ->whereDate('ends_on', '>=', today())
            ->where('user_id', '!=', $listing->user_id)
            // Issue #12: leave out requests from people the donor has blocked, or who have blocked the donor.
            ->whereNotIn('user_id', Block::idsHiddenFrom($listing->donor))
            // Issue #12: suspended people's requests are hidden, so they aren't matched either.
            ->whereNotIn('user_id', User::suspendedIds())
            ->whereRaw(
                'ST_DWithin(location, (SELECT location FROM listings WHERE id = ?), radius_km * 1000)',
                [$listing->id],
            )
            ->with('requester')
            ->get();

        // The words in the listing, worked out once.
        $listingWords = FoodRequest::keywords($listing->title.' '.$listing->description);

        foreach ($nearby as $request) {
            // Step 2: every request word must be in the listing.
            if (array_diff(FoodRequest::keywords($request->title), $listingWords) !== []) {
                continue;
            }

            // Step 3: every diet they asked for must be on the listing.
            if (array_diff($request->dietary_tags, $listing->dietary_tags) !== []) {
                continue;
            }

            // Remember the match. The primary key stops the same pair being saved twice,
            // so insertOrIgnore gives back 0 if they've already been told about this listing.
            $added = DB::table('food_request_matches')->insertOrIgnore([
                'food_request_id' => $request->id,
                'listing_id' => $listing->id,
                'created_at' => now(),
            ]);

            if ($added === 1) {
                $request->requester->notify(new RequestMatched($request, $listing));
            }
        }
    }
}
