<?php

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Notifications\ListingTakenDown;
use Illuminate\Notifications\DatabaseNotification;

// Issue #10: the Notifications page and the bell. People only ever see and change
// their own notifications. The test queue runs straight away, so notify() saves the row.

// Before each test: two people, each with one notification.
beforeEach(function () {
    $this->user = User::factory()->create();
    $this->other = User::factory()->create();

    $mine = Listing::factory()->create(['user_id' => $this->user->id, 'title' => 'My bread']);
    $theirs = Listing::factory()->create(['user_id' => $this->other->id, 'title' => 'Their soup']);

    $this->user->notify(new ListingTakenDown($mine));
    $this->other->notify(new ListingTakenDown($theirs));

    $this->mine = $this->user->notifications()->sole();
    $this->theirs = $this->other->notifications()->sole();
});

it('needs the user to be logged in', function () {
    $this->get(route('notifications.index'))->assertRedirect('/login');
});

it('shows only my own notifications', function () {
    $this->actingAs($this->user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('My bread')
        ->assertDontSee('Their soup');
});

it('shows the unread count in the bell for screen readers', function () {
    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertSee('Notifications, 1 unread');

    $this->mine->markAsRead();

    $this->actingAs($this->user)
        ->get(route('dashboard'))
        ->assertSee('Notifications, 0 unread');
});

it('opens a notification, marks it as read and goes to its link', function () {
    $this->actingAs($this->user)
        ->patch(route('notifications.open', $this->mine->id))
        ->assertRedirect(route('listings.mine'));

    expect($this->mine->fresh()->read_at)->not->toBeNull();
});

it('marks one notification as read', function () {
    $this->actingAs($this->user)
        ->patch(route('notifications.read', $this->mine->id))
        ->assertRedirect();

    expect($this->mine->fresh()->read_at)->not->toBeNull();
});

it('does not let me open or mark someone else\'s notification', function () {
    $this->actingAs($this->user)->patch(route('notifications.open', $this->theirs->id))->assertForbidden();
    $this->actingAs($this->user)->patch(route('notifications.read', $this->theirs->id))->assertForbidden();

    expect($this->theirs->fresh()->read_at)->toBeNull();
});

it('marks all of my notifications as read, and nobody else\'s', function () {
    $this->actingAs($this->user)
        ->patch(route('notifications.read-all'))
        ->assertRedirect();

    expect($this->mine->fresh()->read_at)->not->toBeNull()
        ->and($this->theirs->fresh()->read_at)->toBeNull();
});

it('includes my notifications in my data download, and nobody else\'s', function () {
    $data = $this->actingAs($this->user)->get(route('account.export.download'))->json();

    expect($data['notifications'])->toHaveCount(1)
        ->and($data['notifications'][0]['message'])->toContain('My bread')
        ->and(json_encode($data))->not->toContain('Their soup');
});

it('deletes my notifications with my account', function () {
    $this->actingAs($this->user)->delete('/profile', ['password' => 'password']);

    expect(DatabaseNotification::query()->where('notifiable_id', $this->user->id)->exists())->toBeFalse()
        ->and($this->theirs->fresh())->not->toBeNull();
});
