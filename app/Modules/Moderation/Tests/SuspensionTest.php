<?php

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Enums\AuditAction;
use App\Modules\Moderation\Enums\ReportStatus;
use App\Modules\Moderation\Models\AuditLog;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Requests\Notifications\RequestMatched;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Notifications\ReservationCancelled;
use Illuminate\Support\Facades\Notification;

// Issue #12: what happens while someone is suspended, and lifting it.
// Their active listings and open requests are hidden from everyone else, the reservations
// on their food are cancelled, and an admin can lift it (recorded in the audit log),
// which shows their listings and requests again.

// Every test uses the pretend postcodes.io, an admin, a moderator, a donor with a listing and a viewer.
beforeEach(function () {
    fakePostcodesIo();
    $this->admin = User::factory()->role(Role::Admin)->create();
    $this->moderator = User::factory()->role(Role::Moderator)->create();
    $this->listing = Listing::factory()->create(['title' => 'Tins of chickpeas']);
    $this->donor = $this->listing->donor;
    $this->viewer = User::factory()->create();
});

// The moderator suspends the donor through a report about their listing.
function suspendDonor(): void
{
    $report = new Report(['reason' => 'spam']);
    $report->user_id = User::factory()->create()->id;
    $report->reportable()->associate(test()->listing);
    $report->status = ReportStatus::Open;
    $report->save();

    test()->actingAs(test()->moderator)->patch(route('moderation.suspend', $report))->assertRedirect();
}

// The search page from the listing's own spot, 1 km around.
function searchHere(): string
{
    return route('search.results', ['latitude' => 51.501009, 'longitude' => -0.141588, 'radius' => 1]);
}

// --- Hidden while suspended ---

// Search and the listing page hide a suspended donor's listing from everyone else.
it('hides a suspended donor\'s listings from everyone else', function () {
    suspendDonor();

    $this->actingAs($this->viewer)->get(searchHere())->assertOk()->assertDontSee('Tins of chickpeas');
    $this->actingAs($this->viewer)->get(route('listings.show', $this->listing))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('reservations.store', $this->listing), ['portions' => 1])->assertForbidden();

    // The listing itself is still active, so it can come back.
    expect($this->listing->fresh()->isActive())->toBeTrue();
});

// The board hides a suspended person's open requests, and they aren't matched.
it('hides a suspended person\'s requests and does not match them', function () {
    Notification::fake();
    FoodRequest::factory()->create(['user_id' => $this->donor->id, 'title' => 'Basmati rice']);
    suspendDonor();

    $this->actingAs($this->viewer)->get(route('requests.index', ['postcode' => 'SW1A 1AA', 'radius' => 2]))
        ->assertOk()
        ->assertDontSee('Basmati rice');

    $this->actingAs($this->viewer)->post(route('listings.store'), listingFormData(['title' => 'Basmati rice']));
    Notification::assertNotSentTo($this->donor, RequestMatched::class);
});

// Suspending a donor cancels the Pending and Confirmed reservations on their food,
// puts the portions back, and tells the recipients. Finished ones are left alone.
it('cancels the suspended donor\'s pending and confirmed reservations', function () {
    Notification::fake();
    $pending = Reservation::factory()->create(['listing_id' => $this->listing->id]);
    $confirmed = Reservation::factory()->status(ReservationStatus::Confirmed)->create(['listing_id' => $this->listing->id]);
    $collected = Reservation::factory()->status(ReservationStatus::Collected)->create(['listing_id' => $this->listing->id]);
    // Their own reservation on someone else's food isn't touched.
    $asRecipient = Reservation::factory()->create(['user_id' => $this->donor->id]);

    suspendDonor();

    expect($pending->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($confirmed->fresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($collected->fresh()->status)->toBe(ReservationStatus::Collected)
        ->and($asRecipient->fresh()->status)->toBe(ReservationStatus::Pending)
        ->and($this->listing->fresh()->portions)->toBe(6);

    Notification::assertSentTo($pending->recipient, ReservationCancelled::class);
    Notification::assertSentTo($confirmed->recipient, ReservationCancelled::class);
});

// --- Lifting a suspension ---

// An admin lifts the suspension from "Manage users", and it's recorded in the audit log.
it('lets an admin lift a suspension and records it', function () {
    suspendDonor();

    $this->actingAs($this->admin)->get(route('admin.users.index'))->assertSee('Suspended')->assertSee('Lift suspension');

    $this->actingAs($this->admin)->delete(route('admin.users.lift-suspension', $this->donor))
        ->assertRedirect(route('admin.users.index'));

    expect($this->donor->fresh()->isSuspended())->toBeFalse();

    $entry = AuditLog::where('action', AuditAction::SuspensionLifted->value)->sole();
    expect($entry->actor_id)->toBe($this->admin->id)
        ->and($entry->target_user_id)->toBe($this->donor->id);

    $this->actingAs($this->admin)->get(route('admin.audit-log'))->assertSee('Lifted suspension');
});

// Once lifted, they can log in, and their listings and requests show again.
it('shows their listings and requests again once the suspension is lifted', function () {
    FoodRequest::factory()->create(['user_id' => $this->donor->id, 'title' => 'Basmati rice']);
    suspendDonor();
    $this->actingAs($this->admin)->delete(route('admin.users.lift-suspension', $this->donor));

    $this->actingAs($this->viewer)->get(searchHere())->assertSee('Tins of chickpeas');
    $this->actingAs($this->viewer)->get(route('listings.show', $this->listing))->assertOk();
    $this->actingAs($this->viewer)->get(route('requests.index', ['postcode' => 'SW1A 1AA', 'radius' => 2]))->assertSee('Basmati rice');

    auth()->logout();
    $this->post('/login', ['email' => $this->donor->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($this->donor);
});

// Moderators and normal users can't lift a suspension, and nothing is recorded.
it('only lets admins lift a suspension', function (Role $role) {
    suspendDonor();

    $this->actingAs(User::factory()->role($role)->create())
        ->delete(route('admin.users.lift-suspension', $this->donor))
        ->assertForbidden();

    expect($this->donor->fresh()->isSuspended())->toBeTrue()
        ->and(AuditLog::where('action', AuditAction::SuspensionLifted->value)->count())->toBe(0);
})->with([Role::Moderator, Role::Individual]);

// Someone who isn't suspended can't have a suspension lifted.
it('does not lift a suspension that is not there', function () {
    $this->actingAs($this->admin)->delete(route('admin.users.lift-suspension', $this->viewer))->assertForbidden();

    expect(AuditLog::count())->toBe(0);
});
