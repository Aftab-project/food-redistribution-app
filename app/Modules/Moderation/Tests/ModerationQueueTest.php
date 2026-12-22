<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\AuditLog;
use App\Modules\Moderation\Models\Report;
use App\Modules\Moderation\Notifications\ItemRemovedByModerator;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

// Issue #12: the moderation queue (moderators and admins only), its three buttons
// (dismiss, remove the item, suspend the person who posted it), what suspension stops,
// and the audit entry each button adds.

// Every test uses the pretend postcodes.io, a pretend private disk and a moderator.
beforeEach(function () {
    fakePostcodesIo();
    Storage::fake('local');
    $this->moderator = User::factory()->role(Role::Moderator)->create();
});

// Saves an open report about an item from a new person (or the one given).
function reportAbout($item, string $reason = 'spam', ?string $note = null, ?User $by = null): Report
{
    $report = new Report(['reason' => $reason, 'note' => $note]);
    $report->user_id = ($by ?? User::factory()->create())->id;
    $report->reportable()->associate($item);
    $report->status = ReportStatus::Open;
    $report->save();

    return $report;
}

// --- Who can open the queue ---

// Individuals and food businesses can't open the queue; moderators and admins can.
it('only lets moderators and admins open the queue', function (Role $role, bool $allowed) {
    $response = $this->actingAs(User::factory()->role($role)->create())->get(route('moderation.queue'));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    [Role::Individual, false],
    [Role::FoodBusiness, false],
    [Role::Moderator, true],
    [Role::Admin, true],
]);

// Nobody but moderators and admins can press the buttons either.
it('does not let normal users act on reports', function (string $button) {
    $report = reportAbout(Listing::factory()->create());

    $this->actingAs(User::factory()->create())->patch(route($button, $report))->assertForbidden();

    expect($report->fresh()->isOpen())->toBeTrue()
        ->and(AuditLog::count())->toBe(0);
})->with(['moderation.dismiss', 'moderation.remove', 'moderation.suspend']);

// Someone who isn't logged in is sent to the login page.
it('needs the user to be logged in to open the queue', function () {
    $this->get(route('moderation.queue'))->assertRedirect('/login');
});

// --- What the queue shows ---

// Each item shows once, with its open report count, every reason and note.
it('lists open reports with the item, reason, note and count', function () {
    $listing = Listing::factory()->create(['title' => 'Mouldy bread']);
    reportAbout($listing, 'unsafe_food', 'It was green.');
    reportAbout($listing, 'wrong_allergens');
    reportAbout(FoodRequest::factory()->create(['title' => 'Cheap phones']), 'spam');

    $this->actingAs($this->moderator)->get(route('moderation.queue'))
        ->assertOk()
        ->assertSee('Listing:')
        ->assertSee('Mouldy bread')
        ->assertSee('2 reports')
        ->assertSee('Unsafe food')
        ->assertSee('It was green.')
        ->assertSee('Wrong allergen information')
        ->assertSee('Request:')
        ->assertSee('Cheap phones')
        ->assertSee('1 report');
});

// Reports already dealt with don't show.
it('does not show reports that have been dealt with', function () {
    $report = reportAbout(Listing::factory()->create(['title' => 'Old news']));
    $report->status = ReportStatus::Dismissed;
    $report->save();

    $this->actingAs($this->moderator)->get(route('moderation.queue'))
        ->assertDontSee('Old news')
        ->assertSee('There are no open reports.');
});

// --- Dismiss ---

// Dismissing closes every open report about the item and adds an audit entry.
it('dismisses all open reports about the item', function () {
    $listing = Listing::factory()->create();
    $first = reportAbout($listing);
    $second = reportAbout($listing);
    $otherItem = reportAbout(Listing::factory()->create());

    $this->actingAs($this->moderator)->patch(route('moderation.dismiss', $first))
        ->assertRedirect(route('moderation.queue'));

    expect($first->fresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($second->fresh()->status)->toBe(ReportStatus::Dismissed)
        ->and($first->fresh()->resolved_by)->toBe($this->moderator->id)
        ->and($otherItem->fresh()->isOpen())->toBeTrue()
        ->and($listing->fresh()->isActive())->toBeTrue();

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::ReportsDismissed)
        ->and($entry->actor_id)->toBe($this->moderator->id)
        ->and($entry->subject_type)->toBe('listing')
        ->and($entry->subject_id)->toBe($listing->id)
        ->and($entry->target_user_id)->toBe($listing->user_id)
        ->and($entry->details['reports'])->toBe(2);
});

// A report that's been dealt with can't be dealt with again.
it('does not act on a report twice', function () {
    $report = reportAbout(Listing::factory()->create());
    $this->actingAs($this->moderator)->patch(route('moderation.dismiss', $report));

    $this->actingAs($this->moderator)->patch(route('moderation.dismiss', $report))->assertForbidden();
    expect(AuditLog::count())->toBe(1);
});

// --- Remove the item ---

// Removing a listing takes it down as Removed and cancels its open reservations through the usual code.
it('removes a reported listing and cancels its reservations', function () {
    $listing = Listing::factory()->create();
    $pending = Reservation::factory()->create(['listing_id' => $listing->id, 'portions' => 1]);
    $confirmed = Reservation::factory()->status(ReservationStatus::Confirmed)->create(['listing_id' => $listing->id, 'portions' => 2]);
    $report = reportAbout($listing);

    $this->actingAs($this->moderator)->patch(route('moderation.remove', $report))
        ->assertRedirect(route('moderation.queue'));

    expect($listing->fresh()->status)->toBe(ListingStatus::Removed)
        ->and($pending->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($report->fresh()->status)->toBe(ReportStatus::Actioned);

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::ListingWithdrawn)
        ->and($entry->subject_id)->toBe($listing->id)
        ->and($entry->target_user_id)->toBe($listing->user_id)
        ->and($entry->details['item'])->toBe('Tins of chickpeas');
});

// Removing a request takes it down as Removed, so it leaves the board.
it('removes a reported request', function () {
    $foodRequest = FoodRequest::factory()->create();
    $report = reportAbout($foodRequest);

    $this->actingAs($this->moderator)->patch(route('moderation.remove', $report));

    expect($foodRequest->fresh()->status)->toBe(FoodRequestStatus::Removed)
        ->and($report->fresh()->status)->toBe(ReportStatus::Actioned);

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::RequestClosed)
        ->and($entry->subject_type)->toBe('food_request')
        ->and($entry->subject_id)->toBe($foodRequest->id)
        ->and($entry->target_user_id)->toBe($foodRequest->user_id);
});

// Removing a photo deletes its row and its file, and leaves the listing up.
it('deletes a reported photo', function () {
    $listing = Listing::factory()->create();
    $path = 'listing-photos/'.$listing->id.'/a.jpg';
    Storage::disk('local')->put($path, UploadedFile::fake()->image('a.jpg')->getContent());
    $photo = $listing->photos()->create(['path' => $path]);
    $report = reportAbout($photo);

    $this->actingAs($this->moderator)->patch(route('moderation.remove', $report));

    expect($listing->photos()->count())->toBe(0)
        ->and($listing->fresh()->isActive())->toBeTrue()
        ->and($report->fresh()->status)->toBe(ReportStatus::Actioned);
    Storage::disk('local')->assertMissing($path);

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::PhotoDeleted)
        ->and($entry->subject_type)->toBe('listing_photo')
        ->and($entry->subject_id)->toBe($photo->id)
        ->and($entry->target_user_id)->toBe($listing->user_id);
});

// An item its owner has already deleted can only be dismissed, and the queue says it's gone.
it('only offers dismiss when the item has been deleted', function () {
    $foodRequest = FoodRequest::factory()->create();
    $report = reportAbout($foodRequest);
    $foodRequest->delete();

    $this->actingAs($this->moderator)->get(route('moderation.queue'))
        ->assertSee('deleted by the person who posted it')
        ->assertSee('Dismiss')
        ->assertDontSee('Close request');

    $this->actingAs($this->moderator)->patch(route('moderation.remove', $report->fresh()))->assertForbidden();
    $this->actingAs($this->moderator)->patch(route('moderation.dismiss', $report->fresh()))->assertRedirect();
});

// --- Suspend ---

// Suspending marks the person who posted the item, closes the reports and adds an audit entry.
it('suspends the person who posted the item', function () {
    $listing = Listing::factory()->create();
    $report = reportAbout($listing);

    $this->actingAs($this->moderator)->patch(route('moderation.suspend', $report))
        ->assertRedirect(route('moderation.queue'));

    expect($listing->donor->fresh()->isSuspended())->toBeTrue()
        ->and($report->fresh()->status)->toBe(ReportStatus::Actioned);

    $entry = AuditLog::sole();
    expect($entry->action)->toBe(AuditAction::UserSuspended)
        ->and($entry->actor_id)->toBe($this->moderator->id)
        ->and($entry->target_user_id)->toBe($listing->user_id);
});

// Moderators can't suspend themselves, other moderators or admins.
it('does not suspend moderators or admins', function (Role $role) {
    $foodRequest = FoodRequest::factory()->create(['user_id' => User::factory()->role($role)->create()->id]);
    $report = reportAbout($foodRequest);

    $this->actingAs($this->moderator)->patch(route('moderation.suspend', $report))->assertForbidden();
    expect($foodRequest->requester->fresh()->isSuspended())->toBeFalse();
})->with([Role::Moderator, Role::Admin]);

// A suspended person can't log in, even with the right password.
it('stops a suspended user logging in', function () {
    $user = User::factory()->create(['suspended_at' => now()]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

// Someone who was logged in when suspended is logged out on their next click.
it('logs out a suspended user who was already logged in', function () {
    $listing = Listing::factory()->create();
    $donor = $listing->donor;
    $this->actingAs($donor)->get(route('listings.mine'))->assertOk();

    $this->actingAs($this->moderator)->patch(route('moderation.suspend', reportAbout($listing)));

    $this->actingAs($donor->fresh())->get(route('listings.mine'))->assertRedirect(route('login'));
    $this->assertGuest();
});

// A suspended person can't post, reserve or report: they're logged out first.
it('stops a suspended user posting, reserving or reporting', function () {
    $user = User::factory()->create(['suspended_at' => now()]);
    $listing = Listing::factory()->create();

    $this->actingAs($user)->post(route('listings.store'), listingFormData())->assertRedirect(route('login'));
    $this->actingAs($user)->post(route('reservations.store', $listing), ['portions' => 1])->assertRedirect(route('login'));
    $this->actingAs($user)->post(route('reports.listing.store', $listing), ['reason' => 'spam'])->assertRedirect(route('login'));

    expect(Listing::count())->toBe(1)
        ->and(Reservation::count())->toBe(0)
        ->and(Report::count())->toBe(0);
});

// The policies say no as well, in case the check on every page is ever skipped.
it('has the policies refuse suspended users too', function () {
    $user = User::factory()->create(['suspended_at' => now()]);
    $listing = Listing::factory()->create();

    expect($user->can('create', Listing::class))->toBeFalse()
        ->and($user->can('create', [Reservation::class, $listing]))->toBeFalse()
        ->and($user->can('create', [Report::class, $listing]))->toBeFalse()
        ->and($user->can('create', FoodRequest::class))->toBeFalse();
});

// --- Telling the owner ---

// The donor is told a moderator removed their listing, with the reasons it was reported for.
it('tells the donor a moderator removed their listing, and why', function () {
    Notification::fake();
    $listing = Listing::factory()->create();
    $report = reportAbout($listing, 'unsafe_food');
    reportAbout($listing, 'wrong_allergens');
    reportAbout($listing, 'unsafe_food');

    $this->actingAs($this->moderator)->patch(route('moderation.remove', $report));

    Notification::assertSentTo($listing->donor, ItemRemovedByModerator::class, fn ($notification) => $notification->message
        === 'A moderator removed your listing "Tins of chickpeas" because it was reported for: Unsafe food, Wrong allergen information.'
        && $notification->url === route('listings.show', $listing, absolute: false));
});

// The person who asked is told a moderator removed their request, with the reason.
it('tells the requester a moderator removed their request, and why', function () {
    Notification::fake();
    $foodRequest = FoodRequest::factory()->create(['title' => 'Cheap phones']);

    $this->actingAs($this->moderator)->patch(route('moderation.remove', reportAbout($foodRequest, 'spam')));

    Notification::assertSentTo($foodRequest->requester, ItemRemovedByModerator::class, fn ($notification) => $notification->message
        === 'A moderator removed your request "Cheap phones" because it was reported for: Spam.');
});

// The donor's listing page and the board say a moderator removed it, not "You withdrew this listing".
it('shows the owner that a moderator removed it', function () {
    $listing = Listing::factory()->create();
    $foodRequest = FoodRequest::factory()->create(['user_id' => $listing->user_id]);
    $this->actingAs($this->moderator)->patch(route('moderation.remove', reportAbout($listing)));
    $this->actingAs($this->moderator)->patch(route('moderation.remove', reportAbout($foodRequest)));

    $this->actingAs($listing->donor)->get(route('listings.show', $listing))
        ->assertSee('A moderator removed this listing after it was reported.')
        ->assertDontSee('You withdrew this listing');
    $this->actingAs($listing->donor)->get(route('listings.mine'))->assertSee('Removed by a moderator');
    $this->actingAs($listing->donor)->get(route('requests.index'))->assertSee('Removed by a moderator');
});

// The donor's own withdraw button still says they withdrew it.
it('still says "You withdrew this listing" when the donor withdraws it', function () {
    $listing = Listing::factory()->create();
    $this->actingAs($listing->donor)->patch(route('listings.withdraw', $listing));

    $this->actingAs($listing->donor)->get(route('listings.show', $listing))->assertSee('You withdrew this listing');
});
