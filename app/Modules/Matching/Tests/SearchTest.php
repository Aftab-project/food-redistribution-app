<?php

use App\Models\User;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Matching\Actions\SearchListings;
use App\Modules\Moderation\Models\Block;
use Illuminate\Support\Facades\DB;

// Issue #7: the "Find food" search, its filters, the ranking and keeping the exact location private.

// In these tests I search from latitude 51.5, longitude -0.12 (central London).
// The listings are put at longitude -0.1234567 so I can check that exact number never reaches the page.
const SEARCH_LAT = 51.5;
const SEARCH_LNG = -0.12;
const LISTING_LNG = -0.1234567;

// Makes a listing a set number of kilometres north of the search point.
// One degree of latitude is about 111.195 km.
function listingKmNorth(float $km, array $attributes = []): Listing
{
    $latitude = SEARCH_LAT + $km / 111.195;

    return Listing::factory()->create(array_merge([
        'location' => DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%F, %F), 4326)', LISTING_LNG, $latitude)),
    ], $attributes));
}

// The results page address for a search from the search point. A test can change any part.
function searchUrl(array $params = []): string
{
    return route('search.results', array_merge([
        'latitude' => SEARCH_LAT,
        'longitude' => SEARCH_LNG,
        'radius' => 5,
    ], $params));
}

// Every test here uses the pretend postcodes.io and a logged-in user.
beforeEach(function () {
    fakePostcodesIo();
    $this->user = User::factory()->create();
});

// Someone who isn't logged in is sent to the login page.
it('needs the user to be logged in', function () {
    $this->get(route('search.index'))->assertRedirect('/login');
    $this->get(searchUrl())->assertRedirect('/login');
});

// The empty search page shows the form.
it('shows the search form', function () {
    $this->actingAs($this->user)->get(route('search.index'))
        ->assertOk()
        ->assertSee('Postcode')
        ->assertSee('Use my location');
});

// The radius: a listing 1.5 km away is hidden at 1 km but shown at 2 km.
it('only finds listings within the chosen radius', function () {
    listingKmNorth(1.5, ['title' => 'Bag of apples']);

    $this->actingAs($this->user)->get(searchUrl(['radius' => 1]))->assertOk()->assertDontSee('Bag of apples');
    $this->actingAs($this->user)->get(searchUrl(['radius' => 2]))->assertOk()->assertSee('Bag of apples');
});

// Only 1, 2, 5 and 10 km are allowed.
it('rejects a radius that is not one of the choices', function () {
    $this->actingAs($this->user)->get(searchUrl(['radius' => 3]))->assertSessionHasErrors('radius');
});

// Searching by postcode looks the postcode up and searches from there.
it('searches from a postcode', function () {
    // The factory puts listings at SW1A 1AA.
    Listing::factory()->create(['title' => 'Box of pasta']);

    $this->actingAs($this->user)
        ->get(route('search.results', ['postcode' => 'sw1a 1aa', 'radius' => 1]))
        ->assertOk()
        ->assertSee('Box of pasta');
});

// A postcode that doesn't exist gives a clear error.
it('shows an error for a postcode that does not exist', function () {
    $this->actingAs($this->user)
        ->get(route('search.results', ['postcode' => 'ZZ1 1ZZ', 'radius' => 1]))
        ->assertSessionHasErrors('postcode');
});

// They need a postcode or their location.
it('needs a postcode or a location', function () {
    $this->actingAs($this->user)
        ->get(route('search.results', ['radius' => 1]))
        ->assertSessionHasErrors('postcode');
});

// Withdrawn listings never show.
it('hides withdrawn listings', function () {
    listingKmNorth(0.5, ['title' => 'Withdrawn bread'])->forceFill(['status' => ListingStatus::Withdrawn])->save();
    listingKmNorth(0.5, ['title' => 'Active bread']);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Active bread')
        ->assertDontSee('Withdrawn bread');
});

// Use-by food past its date never shows. The use-by day itself is still fine.
it('hides use-by food past its date', function () {
    listingKmNorth(0.5, ['title' => 'Old yoghurt', 'date_type' => DateType::UseBy, 'food_date' => today()->subDay()]);
    listingKmNorth(0.5, ['title' => 'Todays yoghurt', 'date_type' => DateType::UseBy, 'food_date' => today()]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Todays yoghurt')
        ->assertDontSee('Old yoghurt');
});

// Best-before food past its date still shows, with the notice.
it('shows best-before food past its date with a notice', function () {
    listingKmNorth(0.5, ['title' => 'Old crisps', 'date_type' => DateType::BestBefore, 'food_date' => today()->subDays(2)]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Old crisps')
        ->assertSee('Past its best-before date');
});

// Ticking an allergen on the page hides listings that contain it.
it('hides listings containing an allergen ticked on the page', function () {
    listingKmNorth(0.5, ['title' => 'Cheese', 'allergen_status' => AllergenStatus::Contains, 'allergens' => ['milk']]);
    listingKmNorth(0.5, ['title' => 'Peanut bar', 'allergen_status' => AllergenStatus::Contains, 'allergens' => ['peanuts', 'soya']]);
    listingKmNorth(0.5, ['title' => 'Plain rice', 'allergen_status' => AllergenStatus::None]);

    $this->actingAs($this->user)->get(searchUrl(['allergens' => ['peanuts']]))
        ->assertSee('Cheese')
        ->assertSee('Plain rice')
        ->assertDontSee('Peanut bar');
});

// Food with unknown allergens is hidden as soon as any allergen filter is on.
it('hides unknown allergens when an allergen filter is on', function () {
    listingKmNorth(0.5, ['title' => 'Mystery cake', 'allergen_status' => AllergenStatus::Unknown]);

    $this->actingAs($this->user)->get(searchUrl(['allergens' => ['eggs']]))->assertDontSee('Mystery cake');
});

// With no allergen filter, unknown allergens still show, with the warning.
it('shows unknown allergens with a warning when no allergen filter is on', function () {
    listingKmNorth(0.5, ['title' => 'Mystery cake', 'allergen_status' => AllergenStatus::Unknown]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Mystery cake')
        ->assertSee('Warning: allergens unknown');
});

// The allergens in a consented allergy profile are used too, without ticking them.
it('uses the allergens in a consented allergy profile', function () {
    $this->user->allergyProfile()->create(['allergens' => ['milk'], 'consented_at' => now()]);
    listingKmNorth(0.5, ['title' => 'Cheese', 'allergen_status' => AllergenStatus::Contains, 'allergens' => ['milk']]);
    listingKmNorth(0.5, ['title' => 'Mystery cake', 'allergen_status' => AllergenStatus::Unknown]);
    listingKmNorth(0.5, ['title' => 'Plain rice', 'allergen_status' => AllergenStatus::None]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Your allergy profile is also used')
        ->assertSee('Plain rice')
        ->assertDontSee('Cheese')
        ->assertDontSee('Mystery cake');
});

// Each dietary filter only shows listings with that tag.
it('applies each dietary filter', function (string $diet) {
    listingKmNorth(0.5, ['title' => 'Tagged food', 'dietary_tags' => [$diet]]);
    listingKmNorth(0.5, ['title' => 'Untagged food', 'dietary_tags' => []]);

    $this->actingAs($this->user)->get(searchUrl(['diets' => [$diet]]))
        ->assertSee('Tagged food')
        ->assertDontSee('Untagged food');
})->with(['halal', 'kosher', 'vegetarian', 'vegan']);

// Every diet ticked must be on the listing.
it('needs every ticked diet to be on the listing', function () {
    listingKmNorth(0.5, ['title' => 'Halal only', 'dietary_tags' => ['halal']]);
    listingKmNorth(0.5, ['title' => 'Halal and kosher', 'dietary_tags' => ['halal', 'kosher']]);

    $this->actingAs($this->user)->get(searchUrl(['diets' => ['halal', 'kosher']]))
        ->assertSee('Halal and kosher')
        ->assertDontSee('Halal only');
});

// Vegan food is also vegetarian, so it shows under the vegetarian filter.
it('counts vegan food as vegetarian', function () {
    listingKmNorth(0.5, ['title' => 'Vegan soup', 'dietary_tags' => ['vegan']]);

    $this->actingAs($this->user)->get(searchUrl(['diets' => ['vegetarian']]))->assertSee('Vegan soup');
});

// The weighted ranking with known data. With 0.5 and 0.5 weights, a 5 km radius and the clock at midday:
//   Near later:   about 0.55 km away, 156 hours left -> 0.5 x 0.11 + 0.5 x 1.00 = about 0.55
//   Far soon:     about 3.01 km away,  12 hours left -> 0.5 x 0.60 + 0.5 x 0.08 = about 0.34
//   Middle later: about 2.01 km away, 156 hours left -> 0.5 x 0.40 + 0.5 x 1.00 = about 0.70
// A lower score comes first, so the order is Far soon, Near later, Middle later.
it('ranks by a mix of distance and time until expiry', function () {
    config(['matching.ranking' => 'weighted', 'matching.weights' => ['distance' => 0.5, 'expiry' => 0.5]]);
    $this->travelTo(today()->setTime(12, 0));

    listingKmNorth(2, ['title' => 'Middle later', 'food_date' => today()->addDays(6)]);
    listingKmNorth(0.5, ['title' => 'Near later', 'food_date' => today()->addDays(6)]);
    listingKmNorth(3, ['title' => 'Far soon', 'food_date' => today()]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSeeInOrder(['Far soon', 'Near later', 'Middle later']);
});

// The weights come from config: with all the weight on distance, the closest comes first.
it('uses the weights from config', function () {
    config(['matching.ranking' => 'weighted', 'matching.weights' => ['distance' => 1, 'expiry' => 0]]);
    $this->travelTo(today()->setTime(12, 0));

    listingKmNorth(3, ['title' => 'Far soon', 'food_date' => today()]);
    listingKmNorth(0.5, ['title' => 'Near later', 'food_date' => today()->addDays(6)]);

    $this->actingAs($this->user)->get(searchUrl())->assertSeeInOrder(['Near later', 'Far soon']);
});

// Distance-only mode (for RQ2) ignores the expiry date and puts the closest first.
it('ranks by distance only in distance mode', function () {
    config(['matching.ranking' => 'distance']);
    $this->travelTo(today()->setTime(12, 0));

    listingKmNorth(3, ['title' => 'Far soon', 'food_date' => today()]);
    listingKmNorth(2, ['title' => 'Middle later', 'food_date' => today()->addDays(6)]);
    listingKmNorth(0.5, ['title' => 'Near later', 'food_date' => today()->addDays(6)]);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSeeInOrder(['Near later', 'Middle later', 'Far soon']);
});

// The exact coordinates and the address never reach the page. The map only gets rounded positions.
it('does not send exact coordinates to the page', function () {
    listingKmNorth(0.5, ['title' => 'Bag of apples']);
    $exactLatitude = SEARCH_LAT + 0.5 / 111.195;

    $response = $this->actingAs($this->user)->get(searchUrl())->assertOk()->assertSee('Bag of apples');

    // Neither exact number (to 4 decimal places or more) is anywhere in the page.
    $response->assertDontSee('-0.1234', false)
        ->assertDontSee(substr(sprintf('%.6F', $exactLatitude), 0, 7), false)
        ->assertDontSee('10 Secret Street');

    // The map gets the position rounded to 2 decimal places.
    $response->assertViewHas('areas', fn ($areas) => $areas[0]['lat'] === round($exactLatitude, 2)
        && $areas[0]['lng'] === round(LISTING_LNG, 2));
});

// The map has the OpenStreetMap credit.
it('shows the OpenStreetMap credit with the map', function () {
    listingKmNorth(0.5);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('id="search-map"', false)
        ->assertSee('https://www.openstreetmap.org/copyright', false)
        ->assertSee('OpenStreetMap');
});

// The radius search uses the GiST index on the location column.
// The table is tiny in tests, so I tell PostgreSQL not to just read every row,
// to check it can use the index (the 50,000-listing timing is a separate k6 test).
it('uses the GiST index for the radius search', function () {
    DB::statement('SET LOCAL enable_seqscan = off');
    $query = app(SearchListings::class)->query(SEARCH_LAT, SEARCH_LNG, 5);

    $plan = collect(DB::select('EXPLAIN '.$query->toSql(), $query->getBindings()))
        ->pluck('QUERY PLAN')->implode("\n");

    expect($plan)->toContain('listings_location_gist');
});

// A listing whose pickup window has ended is hidden straight away, before the scheduler marks it Ended.
it('hides listings whose pickup window has ended', function () {
    listingKmNorth(0.5, [
        'title' => 'Ended bread',
        'pickup_starts_at' => now()->subHours(3),
        'pickup_ends_at' => now()->subHour(),
    ]);
    listingKmNorth(0.5, ['title' => 'Active bread']);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Active bread')
        ->assertDontSee('Ended bread');
});

// Browsing: before a postcode is entered, the page shows every available listing.

// Every available listing shows in the grid, newest first, wherever it is, with no distances.
it('shows every available listing newest first when browsing without a postcode', function () {
    listingKmNorth(0.5, ['title' => 'Older bread', 'created_at' => now()->subDays(2)]);
    listingKmNorth(50, ['title' => 'Newest far apples', 'created_at' => now()]);
    listingKmNorth(3, ['title' => 'Middle soup', 'created_at' => now()->subDay()]);

    $this->actingAs($this->user)->get(route('search.index'))
        ->assertOk()
        ->assertSee('All available food')
        ->assertSee('3 listings')
        ->assertSeeInOrder(['Newest far apples', 'Middle soup', 'Older bread'])
        ->assertDontSee('About 0.5 km')
        // There's no map when browsing, because there's no place to centre it on
        ->assertDontSee('id="search-map"', false);
});

// Browsing uses the same safety rules as a search.
it('hides unavailable food when browsing', function () {
    listingKmNorth(0.5, ['title' => 'Active bread']);
    listingKmNorth(0.5, ['title' => 'Withdrawn bread', 'status' => ListingStatus::Withdrawn]);
    listingKmNorth(0.5, ['title' => 'Old yoghurt', 'food_date' => today()->subDay()]);
    listingKmNorth(0.5, ['title' => 'Gone pasta', 'portions' => 0]);
    listingKmNorth(0.5, ['title' => 'Ended rice', 'pickup_starts_at' => now()->subHours(3), 'pickup_ends_at' => now()->subHour()]);
    listingKmNorth(0.5, ['title' => 'Mystery cake', 'allergen_status' => AllergenStatus::Unknown]);

    $this->actingAs($this->user)->get(route('search.index'))
        ->assertSee('Active bread')
        ->assertSee('Mystery cake')
        ->assertSee('Warning: allergens unknown')
        ->assertDontSee('Withdrawn bread')
        ->assertDontSee('Old yoghurt')
        ->assertDontSee('Gone pasta')
        ->assertDontSee('Ended rice');
});

// The diet and allergen filters, and a consented allergy profile, work when browsing too.
it('uses the filters and the allergy profile when browsing', function () {
    $this->user->allergyProfile()->create(['allergens' => ['milk'], 'consented_at' => now()]);
    listingKmNorth(0.5, ['title' => 'Cheese', 'allergen_status' => AllergenStatus::Contains, 'allergens' => ['milk'], 'dietary_tags' => ['vegetarian']]);
    listingKmNorth(0.5, ['title' => 'Peanut bar', 'allergen_status' => AllergenStatus::Contains, 'allergens' => ['peanuts'], 'dietary_tags' => ['vegan']]);
    listingKmNorth(0.5, ['title' => 'Halal chicken', 'dietary_tags' => ['halal']]);
    listingKmNorth(0.5, ['title' => 'Vegan soup', 'dietary_tags' => ['vegan']]);

    $this->actingAs($this->user)->get(route('search.index', ['allergens' => ['peanuts'], 'diets' => ['vegetarian']]))
        ->assertSee('Your allergy profile is also used')
        ->assertSee('Vegan soup')
        ->assertDontSee('Cheese')
        ->assertDontSee('Peanut bar')
        ->assertDontSee('Halal chicken');
});

// Listings from someone they've blocked are hidden when browsing.
it('hides blocked people\'s listings when browsing', function () {
    $listing = listingKmNorth(0.5, ['title' => 'Blocked bread']);
    Block::query()->create(['blocker_id' => $this->user->id, 'blocked_id' => $listing->user_id, 'blocked_from' => 'Test']);

    $this->actingAs($this->user)->get(route('search.index'))->assertDontSee('Blocked bread');
});

// Each card has "View details" and a "Reserve" link to the Reserve panel, but not on their own listing.
it('links each card to the listing and its Reserve panel', function () {
    $other = listingKmNorth(0.5, ['title' => 'Someone elses bread']);
    listingKmNorth(0.5, ['title' => 'My own bread', 'user_id' => $this->user->id]);

    $response = $this->actingAs($this->user)->get(route('search.index'))
        ->assertSee('View details')
        ->assertSee(route('listings.show', $other).'#reserve', false);

    // Only one Reserve button: the other person's listing
    expect(substr_count($response->getContent(), '#reserve"'))->toBe(1);
});

// The remembered postcode.

// After a postcode search, the postcode is filled in next time they open Find food.
it('remembers the last postcode in the session', function () {
    $this->actingAs($this->user)
        ->get(route('search.results', ['postcode' => 'sw1a 1aa', 'radius' => 1]))
        ->assertOk()
        ->assertSessionHas('search.postcode', 'SW1A 1AA');

    $this->actingAs($this->user)->get(route('search.index'))
        ->assertSee('value="SW1A 1AA"', false);
});

// A search with the browser location doesn't save anything, and a postcode that wasn't found isn't saved.
it('does not remember a location or a postcode that was not found', function () {
    $this->actingAs($this->user)->get(searchUrl())->assertSessionMissing('search.postcode');
    $this->actingAs($this->user)
        ->get(route('search.results', ['postcode' => 'ZZ1 1ZZ', 'radius' => 1]))
        ->assertSessionMissing('search.postcode');
});

// The sort options.

// Nearest puts the closest first, whatever the expiry.
it('sorts search results by nearest', function () {
    listingKmNorth(2, ['title' => 'Middle later', 'food_date' => today()->addDays(6)]);
    listingKmNorth(4, ['title' => 'Far soon', 'food_date' => today()]);
    listingKmNorth(0.5, ['title' => 'Near later', 'food_date' => today()->addDays(6)]);

    $this->actingAs($this->user)->get(searchUrl(['sort' => 'nearest']))
        ->assertSeeInOrder(['Near later', 'Middle later', 'Far soon']);
});

// Ending soonest puts the pickup window that ends first at the top, in a search and when browsing.
it('sorts by the pickup window that ends soonest', function (string $page) {
    listingKmNorth(0.5, ['title' => 'Ends last', 'pickup_ends_at' => today()->addDays(2)->setTime(18, 0)]);
    listingKmNorth(3, ['title' => 'Ends first', 'pickup_ends_at' => today()->addDay()->setTime(11, 0)]);
    listingKmNorth(1, ['title' => 'Ends middle', 'pickup_ends_at' => today()->addDay()->setTime(16, 0)]);

    $url = $page === 'search' ? searchUrl(['sort' => 'ending']) : route('search.index', ['sort' => 'ending']);

    $this->actingAs($this->user)->get($url)
        ->assertSeeInOrder(['Ends first', 'Ends middle', 'Ends last']);
})->with(['search', 'browse']);

// Best match is the default after a search, and Newest when browsing. The one in use is marked.
it('shows the sort choices for each page with the default marked', function () {
    listingKmNorth(0.5);

    $this->actingAs($this->user)->get(searchUrl())
        ->assertSee('Best match')
        ->assertSee('Nearest')
        ->assertSee('Ending soonest')
        ->assertSeeInOrder(['aria-current="true"', 'Best match'], false);

    $this->actingAs($this->user)->get(route('search.index'))
        ->assertSee('Newest')
        ->assertSee('Ending soonest')
        ->assertDontSee('Best match')
        ->assertDontSee('>Nearest<', false);
});

// A sort that doesn't fit the page uses the default. One that doesn't exist is an error.
it('uses the default for a sort that does not fit the page and rejects an unknown one', function () {
    listingKmNorth(0.5, ['title' => 'Older bread', 'created_at' => now()->subDay()]);
    listingKmNorth(0.5, ['title' => 'Newer bread', 'created_at' => now()]);

    // Nearest needs a place to measure from, so browsing falls back to Newest
    $this->actingAs($this->user)->get(route('search.index', ['sort' => 'nearest']))
        ->assertOk()
        ->assertSeeInOrder(['Newer bread', 'Older bread']);

    $this->actingAs($this->user)->get(searchUrl(['sort' => 'cheapest']))->assertSessionHasErrors('sort');
});
