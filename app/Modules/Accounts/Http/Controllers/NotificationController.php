<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #10: the Notifications page, opening a notification, and marking them as read.
// The list only ever loads the logged-in person's own notifications,
// and NotificationPolicy checks each one before it's opened or marked.
class NotificationController extends Controller
{
    // The Notifications page: newest first, 20 to a page.
    public function index(Request $request): View
    {
        return view('accounts::notifications', [
            'notifications' => $request->user()->notifications()->paginate(20),
        ]);
    }

    // Open one: mark it as read, then go to the page it links to.
    public function open(string $id): RedirectResponse
    {
        $notification = $this->findAndAuthorize($id);

        $notification->markAsRead();

        // The link is always a path inside this app (e.g. /listings/5).
        // If it's anything else, go back to the Notifications page instead.
        $url = $notification->data['url'] ?? '';
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            $url = route('notifications.index');
        }

        return redirect()->to($url);
    }

    // Mark one as read without opening it.
    public function read(string $id): RedirectResponse
    {
        $this->findAndAuthorize($id)->markAsRead();

        return back()->with('status', 'notification-read');
    }

    // Mark all of the logged-in person's notifications as read.
    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'notifications-read');
    }

    // Find the notification (or show "not found"), then check it belongs to this person.
    private function findAndAuthorize(string $id): DatabaseNotification
    {
        $notification = DatabaseNotification::query()->findOrFail($id);

        Gate::authorize('update', $notification);

        return $notification;
    }
}
