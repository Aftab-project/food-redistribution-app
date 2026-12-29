<?php

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Requests\Actions\NotifyMatchingRequesters;
use App\Modules\Requests\Jobs\CloseExpiredRequests;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Requests\Notifications\RequestMatched;
use Illuminate\Support\Facades\Notification;

// Issue #11: the community request board: posting, the board, closing and deleting,
// matching new listings, notifying once, the scheduler and the rate limit.

// Every test here uses the pretend postcodes.io (see tests/Pest.php).
beforeEach(fn () => fakePostcodesIo());

// The form for a request, with anything changed that a test needs.
function requestFormData(array $overrides = []): array
{
    return array_merge([
        'title' => 'Chickpeas',
        'dietary_tags' => [],
        'postcode' => 'sw1a 1aa',
        'radius_km' => 2,
        'ends_on' => today()->addDays(7)->toDateString(),
    ], $overrides);
}

// A point about 3.3 km north of SW1A 1AA (longitude, latitude).
const FURTHER_NORTH = [-0.141588, 51.531];

// --- Posting ---

// A request is saved with its postcode turned into a point.
it('saves a request', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('requests.store'), requestFormData(['dietary_tags' => ['halal']]))
        ->assertRedirect(route('requests.index'));

    $request = FoodRequest::first();
    expect($request->user_id)->toBe($user->id)
        ->and($request->postcode)->toBe('SW1A 1AA')
        ->and($request->dietary_tags)->toBe(['halal'])
        ->and($request->radius_km)->toBe(2)
        ->and($request->isOpen())->toBeTrue();
});

// The radius must be 1, 2, 5 or 10 km.
it('only allows the radius choices', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('requests.store'), requestFormData(['radius_km' => 3]))
        ->assertSessionHasErrors('radius_km');
});

// The end date can be today up to 14 days away, but not further or in the past.
it('limits the end date to 14 days away', function (int $days, bool $ok) {
    $response = $this->actingAs(User::factory()->create())
        ->post(route('requests.store'), requestFormData(['ends_on' => today()->addDays($days)->toDateString()]));

    $ok ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('ends_on');
})->with([
    'today' => [0, true],
    '14 days' => [14, true],
    '15 days' => [15, false],
    'yesterday' => [-1, false],
]);

// A title of only short common words could never match anything, so it's refused.
it('needs a title with a word that can be matched', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('requests.store'), requestFormData(['title' => 'any of the']))
        ->assertSessionHasErrors('title');
});

// A postcode that doesn't exist gives the same friendly error as listings.
it('shows a friendly error for an invalid postcode', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('requests.store'), requestFormData(['postcode' => 'ZZ99 9ZZ']))
        ->assertSessionHasErrors(['postcode' => 'We couldn\'t find that postcode. Check it and try again.']);

    expect(FoodRequest::count())->toBe(0);
});

// Each person can post 5 requests a day. The 6th is refused.
it('limits posting to 5 requests a day', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)->post(route('requests.store'), requestFormData())->assertRedirect();
    }

    $this->actingAs($user)->post(route('requests.store'), requestFormData())->assertStatus(429);
    expect(FoodRequest::count())->toBe(5);

    // Someone else can still post.
    $this->actingAs(User::factory()->create())->post(route('requests.store'), requestFormData())->assertRedirect();
});

// Looking at other pages doesn't use up the posting allowance.
it('keeps the posting limit separate from viewing the board', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)->get(route('requests.index'))->assertOk();
    }

    $this->actingAs($user)->post(route('requests.store'), requestFormData())->assertRedirect();
});

// --- The board ---

// The board shows nearby open requests by area only, newest first, and hides far,
// closed and ended ones.
it('shows open requests near the postcode, newest first, by area only', function () {
    FoodRequest::factory()->create(['title' => 'Older rice', 'created_at' => now()->subDay()]);
    FoodRequest::factory()->create(['title' => 'Newer pasta']);
    FoodRequest::factory()->at(...FURTHER_NORTH)->create(['title' => 'Far away bread']);
    FoodRequest::factory()->create(['title' => 'Closed milk', 'status' => 'closed']);
    FoodRequest::factory()->create(['title' => 'Ended eggs', 'ends_on' => today()->subDay()]);

    $response = $this->actingAs(User::factory()->create())
        ->get(route('requests.index', ['postcode' => 'sw1a1aa', 'radius' => 2]))
        ->assertOk()
        ->assertSeeInOrder(['Newer pasta', 'Older rice'])
        ->assertDontSee('Far away bread')
        ->assertDontSee('Closed milk')
        ->assertDontSee('Ended eggs')
        ->assertSee('SW1A');

    // The full postcode is never shown, only the area. (The search box shows "sw1a1aa" as typed.)
    expect($response->getContent())->not->toContain('SW1A 1AA');
});

// A bigger radius on the board reaches further.
it('uses the radius chosen on the board', function () {
    FoodRequest::factory()->at(...FURTHER_NORTH)->create(['title' => 'Far away bread']);

    $this->actingAs(User::factory()->create())
        ->get(route('requests.index', ['postcode' => 'SW1A 1AA', 'radius' => 5]))
        ->assertSee('Far away bread');
});

// --- Closing and deleting ---

// The person who asked can close their request. It then leaves the board.
it('lets the requester close their request', function () {
    $request = FoodRequest::factory()->create();

    $this->actingAs($request->requester)->patch(route('requests.close', $request))
        ->assertRedirect(route('requests.index'));

    expect($request->fresh()->isOpen())->toBeFalse();
});

// The person who asked can delete their request.
it('lets the requester delete their request', function () {
    $request = FoodRequest::factory()->create();

    $this->actingAs($request->requester)->delete(route('requests.destroy', $request))
        ->assertRedirect(route('requests.index'));

    expect(FoodRequest::count())->toBe(0);
});

// Nobody else can close or delete it.
it('stops other people closing or deleting a request', function () {
    $request = FoodRequest::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($other)->patch(route('requests.close', $request))->assertForbidden();
    $this->actingAs($other)->delete(route('requests.destroy', $request))->assertForbidden();

    expect($request->fresh()->isOpen())->toBeTrue();
});

// --- Matching new listings ---

// Posting a listing that matches tells the requester, with a link to the listing.
it('notifies a requester when a matching listing is posted', function () {
    Notification::fake();
    $request = FoodRequest::factory()->create(['title' => 'chickpeas']);

    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData());

    $listing = Listing::first();
    Notification::assertSentTo($request->requester, RequestMatched::class,
        fn ($notification) => $notification->url === route('listings.show', $listing, absolute: false));
});

// The listing must be inside the request's own radius.
it('only matches listings inside the request radius', function (int $radius, bool $matches) {
    Notification::fake();
    $request = FoodRequest::factory()->at(...FURTHER_NORTH)->create(['radius_km' => $radius]);

    app(NotifyMatchingRequesters::class)->handle(Listing::factory()->create());

    $matches
        ? Notification::assertSentTo($request->requester, RequestMatched::class)
        : Notification::assertNothingSent();
})->with([
    '2 km is too small' => [2, false],
    '5 km is enough' => [5, true],
]);

// Every word in the request title must be in the listing's title or description,
// ignoring case and short common words.
it('matches on the words in the request title', function (string $title, bool $matches) {
    Notification::fake();
    $request = FoodRequest::factory()->create(['title' => $title]);

    // The factory listing is "Tins of chickpeas", "Four unopened tins."
    app(NotifyMatchingRequesters::class)->handle(Listing::factory()->create());

    $matches
        ? Notification::assertSentTo($request->requester, RequestMatched::class)
        : Notification::assertNothingSent();
})->with([
    'word in the title' => ['Chickpeas', true],
    'different case' => ['CHICKPEAS', true],
    'word in the description' => ['unopened', true],
    'common words ignored' => ['Looking for some tins of chickpeas please', true],
    'a word is missing' => ['chickpeas and rice', false],
    'no shared word' => ['Bread', false],
    'part of a word does not count' => ['chick', false],
]);

// The listing must have every diet the request asked for.
it('matches on the dietary tags', function (array $tags, bool $matches) {
    Notification::fake();
    $request = FoodRequest::factory()->create(['dietary_tags' => $tags]);

    app(NotifyMatchingRequesters::class)->handle(Listing::factory()->create(['dietary_tags' => ['vegan', 'halal']]));

    $matches
        ? Notification::assertSentTo($request->requester, RequestMatched::class)
        : Notification::assertNothingSent();
})->with([
    'no diet asked for' => [[], true],
    'one the listing has' => [['halal'], true],
    'both the listing has' => [['halal', 'vegan'], true],
    'one the listing lacks' => [['halal', 'kosher'], false],
]);

// Closed and ended requests don't get matches.
it('does not match closed or ended requests', function (array $state) {
    Notification::fake();
    FoodRequest::factory()->create($state);

    app(NotifyMatchingRequesters::class)->handle(Listing::factory()->create());

    Notification::assertNothingSent();
})->with([
    'closed' => [['status' => 'closed']],
    'ended yesterday' => [['ends_on' => today()->subDay()]],
]);

// Matching the same listing again doesn't tell them a second time.
it('notifies each requester only once per listing', function () {
    Notification::fake();
    $request = FoodRequest::factory()->create();
    $listing = Listing::factory()->create();

    app(NotifyMatchingRequesters::class)->handle($listing);
    app(NotifyMatchingRequesters::class)->handle($listing);

    Notification::assertSentToTimes($request->requester, RequestMatched::class, 1);
});

// A donor with a matching request of their own isn't told about their own listing.
it('never notifies the donor about their own listing', function () {
    Notification::fake();
    $donor = User::factory()->create();
    FoodRequest::factory()->create(['user_id' => $donor->id]);

    $this->actingAs($donor)->post(route('listings.store'), listingFormData());

    expect(Listing::count())->toBe(1);
    Notification::assertNotSentTo($donor, RequestMatched::class);
});

// --- The scheduler ---

// Requests are closed the day after their end date. The end day itself still counts as open.
it('closes requests after their end date', function () {
    $ended = FoodRequest::factory()->create(['ends_on' => today()->subDay()]);
    $endsToday = FoodRequest::factory()->create(['ends_on' => today()]);

    (new CloseExpiredRequests)->handle();

    expect($ended->fresh()->isOpen())->toBeFalse()
        ->and($endsToday->fresh()->isOpen())->toBeTrue();
});

// --- Data rights ---

// Requests are in "Download my data", with the full postcode.
it('includes requests in the data export', function () {
    $request = FoodRequest::factory()->create(['title' => 'Rice']);

    $this->actingAs($request->requester)->get(route('account.export.download'))
        ->assertOk()
        ->assertJsonPath('food_requests.0.title', 'Rice')
        ->assertJsonPath('food_requests.0.postcode', 'SW1A 1AA');
});

// Deleting the account deletes their requests.
it('deletes requests with the account', function () {
    $request = FoodRequest::factory()->create();

    app(\App\Modules\Accounts\Actions\DeleteAccount::class)->handle($request->requester);

    expect(FoodRequest::count())->toBe(0);
});

// Nobody is told about a listing whose pickup window has already ended.
it('does not match a listing whose pickup window has ended', function () {
    Notification::fake();
    FoodRequest::factory()->create(['title' => 'chickpeas']);
    $listing = Listing::factory()->create([
        'pickup_starts_at' => now()->subHours(3),
        'pickup_ends_at' => now()->subHour(),
    ]);

    app(NotifyMatchingRequesters::class)->handle($listing);

    Notification::assertNothingSent();
});
