<?php

use App\Models\User;
use App\Modules\Accounts\Actions\DeleteAccount;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Issue #12: reporting a listing, a listing photo or a request.
// One report per person per item, at most 10 a day, and never your own things.

// Every test uses the pretend postcodes.io and a pretend private disk for photos.
beforeEach(function () {
    fakePostcodesIo();
    Storage::fake('local');
    $this->reporter = User::factory()->create();
});

// A listing with one photo, posted by a new donor.
function listingWithOnePhoto(): Listing
{
    $listing = Listing::factory()->create();
    $listing->photos()->create(['path' => 'listing-photos/'.$listing->id.'/a.jpg']);
    Storage::disk('local')->put('listing-photos/'.$listing->id.'/a.jpg', UploadedFile::fake()->image('a.jpg')->getContent());

    return $listing;
}

// --- Reporting each kind of item ---

// The report form opens for a listing, and the report is saved with its reason and note.
it('lets a user report a listing with a reason and a note', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)->get(route('reports.listing', $listing))
        ->assertOk()
        ->assertSee('Why are you reporting it?')
        ->assertSee('Wrong allergen information');

    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listing), ['reason' => 'wrong_allergens', 'note' => 'It has nuts in it.'])
        ->assertRedirect(route('listings.show', $listing))
        ->assertSessionHas('status', 'report-sent');

    $report = Report::first();
    expect($report->reportable->is($listing))->toBeTrue()
        ->and($report->reportable_type)->toBe('listing')
        ->and($report->reason->value)->toBe('wrong_allergens')
        ->and($report->note)->toBe('It has nuts in it.')
        ->and($report->isOpen())->toBeTrue()
        ->and($report->reporter->is($this->reporter))->toBeTrue();
});

// A photo can be reported on its own.
it('lets a user report a listing photo', function () {
    $listing = listingWithOnePhoto();
    $photo = $listing->photos->first();

    $this->actingAs($this->reporter)->get(route('reports.photo', [$listing, $photo]))->assertOk();
    $this->actingAs($this->reporter)
        ->post(route('reports.photo.store', [$listing, $photo]), ['reason' => 'inappropriate'])
        ->assertRedirect(route('listings.show', $listing));

    expect(Report::first()->reportable->is($photo))->toBeTrue()
        ->and(Report::first()->reportable_type)->toBe('listing_photo')
        ->and(Report::first()->note)->toBeNull();
});

// A photo must belong to the listing in the address.
it('does not report a photo through another listing', function () {
    $listing = listingWithOnePhoto();
    $other = Listing::factory()->create();

    $this->actingAs($this->reporter)
        ->post(route('reports.photo.store', [$other, $listing->photos->first()]), ['reason' => 'spam'])
        ->assertNotFound();
});

// A request on the board can be reported.
it('lets a user report a request', function () {
    $foodRequest = FoodRequest::factory()->create();

    $this->actingAs($this->reporter)->get(route('reports.request', $foodRequest))->assertOk();
    $this->actingAs($this->reporter)
        ->post(route('reports.request.store', $foodRequest), ['reason' => 'spam'])
        ->assertRedirect(route('requests.index'));

    expect(Report::first()->reportable->is($foodRequest))->toBeTrue();
});

// The report links show on the listing page and the board, but not for your own things.
it('shows report links to other people only', function () {
    $listing = listingWithOnePhoto();

    $this->actingAs($this->reporter)->get(route('listings.show', $listing))
        ->assertSee('Report this listing')
        ->assertSee('Report photo');

    $this->actingAs($listing->donor)->get(route('listings.show', $listing))
        ->assertDontSee('Report this listing')
        ->assertDontSee('Report photo');
});

// --- The rules ---

// Only the five reasons are allowed, and a reason is needed.
it('only accepts the listed reasons', function (?string $reason) {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listing), ['reason' => $reason])
        ->assertSessionHasErrors('reason');

    expect(Report::count())->toBe(0);
})->with([null, 'rude', '']);

// Each of the five reasons is accepted.
it('accepts each of the five reasons', function (string $reason) {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listing), ['reason' => $reason])
        ->assertSessionHasNoErrors();
})->with(['unsafe_food', 'wrong_allergens', 'inappropriate', 'spam', 'other']);

// The note is limited to 500 characters.
it('limits the note to 500 characters', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listing), ['reason' => 'other', 'note' => str_repeat('a', 501)])
        ->assertSessionHasErrors('note');
});

// The same person can only report the same item once.
it('allows one report per user per item', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam']);
    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listing), ['reason' => 'other'])
        ->assertSessionHasErrors(['reason' => 'You\'ve already reported this. A moderator will look at it.']);

    expect(Report::count())->toBe(1);
});

// Two different people can both report the same item.
it('lets different people report the same item', function () {
    $listing = Listing::factory()->create();

    $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam']);
    $this->actingAs(User::factory()->create())->post(route('reports.listing.store', $listing), ['reason' => 'spam']);

    expect(Report::count())->toBe(2);
});

// Nobody can report their own listing or request.
it('does not let people report their own things', function () {
    $listing = Listing::factory()->create();
    $foodRequest = FoodRequest::factory()->create();

    $this->actingAs($listing->donor)->post(route('reports.listing.store', $listing), ['reason' => 'spam'])->assertForbidden();
    $this->actingAs($foodRequest->requester)->post(route('reports.request.store', $foodRequest), ['reason' => 'spam'])->assertForbidden();

    expect(Report::count())->toBe(0);
});

// Things people can't see can't be reported: a withdrawn listing or a closed request.
it('does not let people report things they cannot see', function () {
    $listing = Listing::factory()->create(['status' => ListingStatus::Withdrawn]);
    $foodRequest = FoodRequest::factory()->create(['status' => 'closed']);

    $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam'])->assertForbidden();
    $this->actingAs($this->reporter)->post(route('reports.request.store', $foodRequest), ['reason' => 'spam'])->assertForbidden();
});

// Someone who isn't logged in is sent to the login page.
it('needs the user to be logged in to report', function () {
    $listing = Listing::factory()->create();

    $this->post(route('reports.listing.store', $listing), ['reason' => 'spam'])->assertRedirect('/login');
    expect(Report::count())->toBe(0);
});

// Each person can send at most 10 reports a day.
it('limits reports to 10 a day', function () {
    // The pickup window ends in 3 days, so the listings can still be seen (and reported) the next day.
    $listings = Listing::factory()->count(11)->create(['pickup_ends_at' => today()->addDays(3)->setTime(12, 0)]);

    foreach ($listings->take(10) as $listing) {
        $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam'])->assertRedirect();
    }

    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listings->last()), ['reason' => 'spam'])
        ->assertTooManyRequests();

    expect(Report::count())->toBe(10);

    // The next day they can report again.
    $this->travel(1441)->minutes();
    $this->actingAs($this->reporter)
        ->post(route('reports.listing.store', $listings->last()), ['reason' => 'spam'])
        ->assertRedirect();
});

// --- Data rights ---

// Their reports are in "Download my data".
it('includes reports in the data export', function () {
    $listing = Listing::factory()->create();
    $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam', 'note' => 'Advert']);

    $this->actingAs($this->reporter)->get(route('account.export.download'))
        ->assertOk()
        ->assertJsonPath('reports.0.item_type', 'listing')
        ->assertJsonPath('reports.0.item_id', $listing->id)
        ->assertJsonPath('reports.0.reason', 'spam')
        ->assertJsonPath('reports.0.note', 'Advert')
        ->assertJsonPath('reports.0.status', 'open');
});

// Deleting the account deletes the reports they made.
it('deletes reports with the account', function () {
    $listing = Listing::factory()->create();
    $this->actingAs($this->reporter)->post(route('reports.listing.store', $listing), ['reason' => 'spam']);

    app(DeleteAccount::class)->handle($this->reporter);

    expect(Report::count())->toBe(0);
});
