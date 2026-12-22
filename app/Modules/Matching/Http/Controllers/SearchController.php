<?php

namespace App\Modules\Matching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Matching\Actions\SearchListings;
use App\Modules\Matching\Http\Requests\SearchRequest;
use App\Modules\Moderation\Models\Block;
use App\Support\Allergen;
use App\Support\DietaryTag;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupFailed;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Issue #7: the "Find food" page. The search itself happens in SearchListings.
class SearchController extends Controller
{
    // The empty search page, before they've searched.
    public function index(Request $request): View
    {
        return view('matching::search', $this->pageOptions($request) + ['results' => null, 'centre' => null, 'areas' => []]);
    }

    // The search results. SearchRequest has already checked the form.
    public function results(SearchRequest $request, SearchListings $search, PostcodeLookup $postcodes): View
    {
        // Work out where to search from: the browser location, or else the postcode.
        if ($request->filled('latitude')) {
            $centre = ['latitude' => (float) $request->validated('latitude'), 'longitude' => (float) $request->validated('longitude')];
        } else {
            // Turn the postcode into coordinates. If that fails, show the message under the postcode box.
            try {
                $centre = $postcodes->find($request->validated('postcode'));
            } catch (PostcodeLookupFailed $e) {
                throw ValidationException::withMessages(['postcode' => $e->getMessage()]);
            }
        }

        // Run the search.
        $results = $search->handle(
            $centre['latitude'],
            $centre['longitude'],
            (int) $request->validated('radius'),
            $request->allergensToAvoid(),
            $request->validated('diets') ?? [],
            // Issue #12: leave out listings from people they've blocked, or who have blocked them.
            Block::idsHiddenFrom($request->user()),
        );

        // What the map needs for each result: the title, the rounded (approximate) position
        // and a link. Nothing else, so the exact point and the address never reach the page.
        $areas = $results->map(fn ($listing) => [
            'title' => $listing->title,
            'lat' => (float) $listing->area_lat,
            'lng' => (float) $listing->area_lng,
            'url' => route('listings.show', $listing),
        ])->values();

        return view('matching::search', $this->pageOptions($request) + [
            'results' => $results,
            // The search point, rounded to 3 decimal places, only used to centre the map.
            'centre' => ['lat' => round($centre['latitude'], 3), 'lng' => round($centre['longitude'], 3)],
            'areas' => $areas,
        ]);
    }

    // The choices the search form needs.
    private function pageOptions(Request $request): array
    {
        return [
            'radiusOptions' => config('matching.radius_options'),
            'allergens' => Allergen::cases(),
            'dietaryTags' => DietaryTag::cases(),
            // The allergens from their profile (if they agreed), so the page can say they're being used.
            'profileAllergens' => $request->user()->consentedAllergens(),
        ];
    }
}
