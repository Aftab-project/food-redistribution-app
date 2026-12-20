<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Models\Listing;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// Issue #6: posting a listing, the form rules, the postcode lookup,
// the declaration for individuals and the food business check.

// Every test here uses the pretend postcodes.io (see tests/Pest.php).
beforeEach(fn () => fakePostcodesIo());

// An individual fills in the form correctly. The listing is saved with all its details.
it('saves a listing with its safety details', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('listings.store'), listingFormData([
        'allergen_status' => 'contains',
        'allergens' => ['milk', 'gluten'],
        'dietary_tags' => ['halal', 'vegetarian'],
    ]));

    $listing = Listing::first();
    $response->assertRedirect(route('listings.show', $listing));

    expect($listing->user_id)->toBe($user->id)
        ->and($listing->portions)->toBe(4)
        ->and($listing->date_type->value)->toBe('use_by')
        ->and($listing->allergens)->toBe(['milk', 'gluten'])
        ->and($listing->dietary_tags)->toBe(['halal', 'vegetarian'])
        ->and($listing->postcode)->toBe('SW1A 1AA')
        ->and($listing->pickup_address)->toBe('10 Secret Street, London');
});

// The postcode is turned into a PostGIS point at the right place (longitude, latitude).
it('stores the postcode coordinates as a PostGIS point', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData());

    $point = DB::selectOne('SELECT ST_X(location::geometry) AS lng, ST_Y(location::geometry) AS lat, ST_SRID(location::geometry) AS srid FROM listings');

    expect(round($point->lng, 6))->toBe(-0.141588)
        ->and(round($point->lat, 6))->toBe(51.501009)
        ->and($point->srid)->toBe(4326);
});

// The location column has a GiST index, so search can be fast.
it('has a GiST index on the listing location', function () {
    $index = DB::selectOne("SELECT indexdef FROM pg_indexes WHERE tablename = 'listings' AND indexname = 'listings_location_gist'");

    expect($index->indexdef)->toContain('USING gist');
});

// Two listings with the same postcode only ask postcodes.io once. The second uses the saved answer.
it('saves the postcode so it is not looked up again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('listings.store'), listingFormData(['postcode' => 'SW1A 1AA']));
    $this->actingAs($user)->post(route('listings.store'), listingFormData(['postcode' => 'sw1a1aa']));

    expect(Listing::count())->toBe(2)
        ->and(DB::table('postcode_locations')->where('postcode', 'SW1A1AA')->exists())->toBeTrue();
    Http::assertSentCount(1);
});

// A postcode that doesn't exist gives a friendly error, and nothing is saved.
it('shows a friendly error for an invalid postcode', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['postcode' => 'ZZ99 9ZZ']))
        ->assertSessionHasErrors(['postcode' => 'We couldn\'t find that postcode. Check it and try again.']);

    expect(Listing::count())->toBe(0);
});

// Each required box, left empty, gives an error under that box.
it('requires every main field', function (string $field) {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData([$field => '']))
        ->assertSessionHasErrors($field);

    expect(Listing::count())->toBe(0);
})->with(['title', 'description', 'portions', 'date_type', 'food_date', 'pickup_starts_at', 'pickup_ends_at', 'postcode', 'pickup_address']);

// Food past its use-by date can never be listed.
it('rejects a use-by date in the past', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['food_date' => today()->subDay()->toDateString()]))
        ->assertSessionHasErrors('food_date');

    expect(Listing::count())->toBe(0);
});

// The use-by day itself is still OK.
it('accepts a use-by date of today', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['food_date' => today()->toDateString()]))
        ->assertSessionHasNoErrors();

    expect(Listing::count())->toBe(1);
});

// Food past its best-before date can be listed, and its page shows a clear notice.
it('accepts a past best-before date and shows a notice', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('listings.store'), listingFormData(['date_type' => 'best_before', 'food_date' => today()->subDays(2)->toDateString()]))
        ->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->create())
        ->get(route('listings.show', Listing::first()))
        ->assertOk()
        ->assertSee('Past its best-before date');
});

// A date type that isn't use-by or best-before is rejected.
it('rejects an unknown date type', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['date_type' => 'sell_by']))
        ->assertSessionHasErrors('date_type');
});

// The pickup end must be after the start. The same time, or earlier, is rejected.
it('rejects a pickup end that is not after the start', function (string $end) {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData([
            'pickup_starts_at' => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i'),
            'pickup_ends_at' => $end,
        ]))
        ->assertSessionHasErrors(['pickup_ends_at' => 'The pickup end time must be after the start time.']);

    expect(Listing::count())->toBe(0);
})->with([
    'same time' => fn () => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i'),
    'earlier' => fn () => today()->addDay()->setTime(9, 0)->format('Y-m-d H:i'),
]);

// There must be at least one portion.
it('rejects zero portions', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['portions' => 0]))
        ->assertSessionHasErrors(['portions' => 'There must be at least one portion.']);
});

// One of the three allergen options must be picked.
it('requires an allergen option', function () {
    $data = listingFormData();
    unset($data['allergen_status']);

    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), $data)
        ->assertSessionHasErrors(['allergen_status' => 'Choose one of the allergen options.']);
});

// An allergen option that isn't one of the three is rejected.
it('rejects an allergen option that is not one of the three', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['allergen_status' => 'maybe']))
        ->assertSessionHasErrors('allergen_status');
});

// "It contains some" with no allergens ticked is rejected.
it('requires at least one allergen when it contains some', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['allergen_status' => 'contains', 'allergens' => []]))
        ->assertSessionHasErrors('allergens');
});

// An allergen that isn't one of the 14 UK groups is rejected.
it('rejects an allergen that is not one of the 14 groups', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['allergen_status' => 'contains', 'allergens' => ['chocolate']]))
        ->assertSessionHasErrors('allergens.0');
});

// Ticking allergens and also choosing "none" or "unknown" contradicts itself, so it's rejected.
it('rejects ticked allergens with none or unknown', function (string $status) {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['allergen_status' => $status, 'allergens' => ['milk']]))
        ->assertSessionHasErrors('allergens');
})->with(['none', 'unknown']);

// "Unknown" can be saved, and the listing page shows a clear warning.
it('shows a clear warning when allergens are unknown', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['allergen_status' => 'unknown']))
        ->assertSessionHasNoErrors();

    $this->actingAs(User::factory()->create())
        ->get(route('listings.show', Listing::first()))
        ->assertSee('Warning: allergens unknown');
});

// The warning also shows on the donor's "My listings" page.
it('shows the unknown allergens warning on My listings', function () {
    $listing = Listing::factory()->create(['allergen_status' => 'unknown']);

    $this->actingAs($listing->donor)
        ->get(route('listings.mine'))
        ->assertSee('Warning: allergens unknown');
});

// A dietary tag that isn't halal, kosher, vegetarian or vegan is rejected.
it('rejects a dietary tag that is not on the list', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), listingFormData(['dietary_tags' => ['paleo']]))
        ->assertSessionHasErrors('dietary_tags.0');
});

// An individual who doesn't tick the "sealed or whole raw produce" box can't post.
it('requires individuals to tick the declaration', function () {
    $data = listingFormData();
    unset($data['sealed_declaration']);

    $this->actingAs(User::factory()->create())
        ->post(route('listings.store'), $data)
        ->assertSessionHasErrors(['sealed_declaration' => 'You need to confirm the food is sealed packaged food or whole raw produce.']);

    expect(Listing::count())->toBe(0);
});

// When an individual ticks the box, the time is saved with the listing.
it('records when an individual ticked the declaration', function () {
    $this->freezeSecond();

    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData());

    expect(Listing::first()->sealed_declared_at->equalTo(now()))->toBeTrue();
});

// The individual's form shows the declaration box.
it('shows the declaration box to individuals', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('listings.create'))
        ->assertOk()
        ->assertSee('sealed packaged food or whole raw produce');
});

// A food business with a registration number can post, without the declaration box.
it('lets a registered food business post without the declaration', function () {
    $business = User::factory()->role(Role::FoodBusiness)->create();
    $business->businessProfile()->create(['business_name' => 'Corner Bakery', 'food_business_registration_number' => 'FBR-12345']);

    $data = listingFormData();
    unset($data['sealed_declaration']);

    $this->actingAs($business)->post(route('listings.store'), $data)->assertSessionHasNoErrors();

    expect(Listing::count())->toBe(1)
        ->and(Listing::first()->sealed_declared_at)->toBeNull();
});

// A food business without a registration number (canPostListings() is false) can't open the form or post.
it('stops a food business without a registration number from posting', function () {
    $business = User::factory()->role(Role::FoodBusiness)->create();

    $this->actingAs($business)->get(route('listings.create'))->assertForbidden();
    $this->actingAs($business)->post(route('listings.store'), listingFormData())->assertForbidden();

    expect(Listing::count())->toBe(0);
});

// Moderators and admins don't post listings.
it('stops moderators and admins from posting', function (Role $role) {
    $this->actingAs(User::factory()->role($role)->create())
        ->post(route('listings.store'), listingFormData())
        ->assertForbidden();
})->with([Role::Moderator, Role::Admin]);

// Someone who isn't logged in is sent to the login page.
it('needs the user to be logged in to post', function () {
    $this->get(route('listings.create'))->assertRedirect('/login');
    $this->post(route('listings.store'), listingFormData())->assertRedirect('/login');
});

// Each person can post at most 10 listings an hour. The 11th is refused.
it('limits how many listings someone can post in an hour', function () {
    $user = User::factory()->create();

    foreach (range(1, 10) as $i) {
        $this->actingAs($user)->post(route('listings.store'), listingFormData())->assertRedirect();
    }

    $this->actingAs($user)->post(route('listings.store'), listingFormData())->assertTooManyRequests();
    expect(Listing::count())->toBe(10);
});
