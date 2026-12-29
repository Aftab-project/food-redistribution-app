<?php

namespace App\Modules\Matching\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Matching\Enums\SortOrder;
use App\Support\DietaryTag;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

// Issue #7: this file finds listings near a point, filters out unsafe or unwanted ones,
// and puts the rest in order. It works in three steps:
//   1. find listings within the radius (PostGIS ST_DWithin, which uses the GiST index)
//   2. filter: withdrawn, past use-by, allergens and diets
//   3. rank: by a score that mixes distance and time until expiry (or by distance only)
// It can also browse every available listing with no place to measure from (newest first).
class SearchListings
{
    // Only the columns the cards need (user_id is only used to spot their own listings).
    // The exact location and the pickup address are never selected, so they can't reach the page.
    private const COLUMNS = [
        'id', 'user_id', 'title', 'description', 'portions', 'date_type', 'food_date', 'allergen_status', 'allergens',
        'dietary_tags', 'pickup_starts_at', 'pickup_ends_at', 'postcode', 'created_at',
    ];

    // The search point as PostGIS SQL. The two ? are filled with longitude, then latitude.
    private const POINT = 'ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography';

    // Runs the search and gives back the listings in ranked order.
    // Issue #21: with('photos') loads the results' photos in one extra query, for the cards.
    // Issue #12: $hiddenDonors are the ids of people blocked either way, whose listings are left out.
    // $sort picks the order: Best match (the ranking score), Nearest or Ending soonest.
    public function handle(float $latitude, float $longitude, int $radiusKm, array $allergens = [], array $diets = [], array $hiddenDonors = [], SortOrder $sort = SortOrder::Best): Collection
    {
        return $this->query($latitude, $longitude, $radiusKm, $allergens, $diets, $hiddenDonors, $sort)->with('photos')->get();
    }

    // Browsing: every available listing, with no place to measure from, so there are no distances.
    // The same safety filters as a search are used (see available). Newest first, or Ending soonest.
    // It gives back one page of listings at a time.
    public function browse(array $allergens = [], array $diets = [], array $hiddenDonors = [], SortOrder $sort = SortOrder::Newest): LengthAwarePaginator
    {
        $query = $this->available($allergens, $diets, $hiddenDonors)->select(self::COLUMNS)->with('photos');

        if ($sort === SortOrder::Ending) {
            // The pickup window that ends first comes first.
            $query->orderBy('pickup_ends_at');
        } else {
            // The newest listing comes first.
            $query->latest();
        }

        // If two listings tie, the newer one comes first, so the order never changes between pages.
        return $query->orderByDesc('id')->paginate(config('matching.browse_per_page'))->withQueryString();
    }

    // Builds the search query without running it.
    // It's public so a test can check the database uses the GiST index.
    public function query(float $latitude, float $longitude, int $radiusKm, array $allergens = [], array $diets = [], array $hiddenDonors = [], SortOrder $sort = SortOrder::Best): Builder
    {
        // The radius in metres, because PostGIS geography works in metres.
        $radiusMetres = $radiusKm * 1000;

        // Steps 1 and 2: the nearby listings that pass every filter.
        $nearby = $this->nearby($latitude, $longitude, $radiusMetres, $allergens, $diets, $hiddenDonors);

        // Step 3: wrap that in an outer query so I can sort and limit it.
        // I call the inner query "listings" so Laravel still treats each row as a Listing.
        $query = Listing::query()->fromSub($nearby, 'listings');

        if ($sort === SortOrder::Nearest) {
            // Nearest: the closest comes first.
            $query->orderBy('distance_m');
        } elseif ($sort === SortOrder::Ending) {
            // Ending soonest: the pickup window that ends first comes first, then the closest.
            $query->orderBy('pickup_ends_at')->orderBy('distance_m');
        } elseif (config('matching.ranking') === 'distance') {
            // Best match in distance-only mode (for RQ2): the closest comes first.
            $query->orderBy('distance_m');
        } else {
            // Weighted mode. Each part of the score is between 0 and 1:
            //   distance / radius, and hours left / the most hours left in these results.
            // MAX(...) OVER () finds the most hours left across all the results.
            // NULLIF and COALESCE stop a divide by zero when every result has 0 hours left.
            // A lower score comes first. See config/matching.php for the weights.
            $query->orderByRaw(
                '(?::float * distance_m / ?::float) + (?::float * COALESCE(hours_left / NULLIF(MAX(hours_left) OVER (), 0), 0)) ASC',
                [config('matching.weights.distance'), $radiusMetres, config('matching.weights.expiry')],
            );

            // If two listings get the same score, the closer one comes first.
            $query->orderBy('distance_m');
        }

        // Only show the first few results, so the page and map stay quick.
        return $query->limit(config('matching.max_results'));
    }

    // Steps 1 and 2: find the listings in the radius, then filter them.
    private function nearby(float $latitude, float $longitude, int $radiusMetres, array $allergens, array $diets, array $hiddenDonors): Builder
    {
        // How many decimal places to keep in the approximate map position.
        $decimals = config('matching.area_decimals');

        return $this->available($allergens, $diets, $hiddenDonors)
            // Only the columns the results page needs (see COLUMNS).
            ->select(self::COLUMNS)
            // How far away it is, in metres, worked out from the exact point inside the database.
            ->selectRaw('ST_Distance(location, '.self::POINT.') AS distance_m', [$longitude, $latitude])
            // Hours left until the end of the date on the food, and never less than 0.
            // (food_date + 1) is midnight at the end of that day.
            ->selectRaw(
                'GREATEST(EXTRACT(EPOCH FROM ((food_date + 1)::timestamp - ?::timestamp)) / 3600, 0)::float AS hours_left',
                [now()->toDateTimeString()],
            )
            // The approximate position for the map: the point rounded to a few decimal places.
            // The rounding happens in the database, so the exact point never leaves it.
            ->selectRaw('ROUND(ST_Y(location::geometry)::numeric, ?) AS area_lat', [$decimals])
            ->selectRaw('ROUND(ST_X(location::geometry)::numeric, ?) AS area_lng', [$decimals])

            // Step 1: only listings within the radius. ST_DWithin on the location column
            // lets PostGIS use the GiST index to skip listings that are far away.
            ->whereRaw('ST_DWithin(location, '.self::POINT.', ?)', [$longitude, $latitude, $radiusMetres]);
    }

    // Step 2: the filters used by both searching and browsing, so browsing is just as safe.
    private function available(array $allergens, array $diets, array $hiddenDonors): Builder
    {
        $query = Listing::query()
            // Hide withdrawn listings.
            ->where('status', ListingStatus::Active->value)

            // Hide listings whose pickup window has ended, even before the scheduler marks them Ended.
            ->where('pickup_ends_at', '>=', now())

            // Issue #12: hide listings from suspended donors, until the suspension is lifted.
            ->whereNotIn('user_id', User::suspendedIds())

            // Issue #8: hide listings with no portions left (all reserved).
            ->where('portions', '>', 0)

            // Hide use-by food that's past its date. Best-before food can still show (with a notice).
            // The use-by day itself still counts as OK.
            ->where(function (Builder $query) {
                $query->where('date_type', DateType::BestBefore->value)
                    ->orWhere('food_date', '>=', today()->toDateString());
            });

        // Issue #12: hide listings from people blocked either way.
        if ($hiddenDonors !== []) {
            $query->whereNotIn('user_id', $hiddenDonors);
        }

        // If any allergens are being avoided...
        if ($allergens !== []) {
            // ...hide listings where the donor doesn't know the allergens, because they might contain them...
            $query->where('allergen_status', '!=', AllergenStatus::Unknown->value);

            // ...and hide listings that contain any of them.
            // "@>" means "the list contains", e.g. ["milk","eggs"] contains ["milk"].
            foreach ($allergens as $allergen) {
                $query->whereRaw('NOT (allergens::jsonb @> ?::jsonb)', [json_encode([$allergen])]);
            }
        }

        // Every diet ticked must be on the listing.
        foreach ($diets as $diet) {
            $query->where(function (Builder $query) use ($diet) {
                // The listing has this dietary tag...
                $query->whereRaw('dietary_tags::jsonb @> ?::jsonb', [json_encode([$diet])]);

                // ...or, for vegetarian, a vegan tag, because vegan food is also vegetarian.
                if ($diet === DietaryTag::Vegetarian->value) {
                    $query->orWhereRaw('dietary_tags::jsonb @> ?::jsonb', [json_encode([DietaryTag::Vegan->value])]);
                }
            });
        }

        return $query;
    }
}
