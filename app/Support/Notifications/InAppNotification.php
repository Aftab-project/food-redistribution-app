<?php

namespace App\Support\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

// Issue #10: the shared part of every in-app notification. No email is ever sent.
// Each notification is just a message and a link, saved in the notifications table.
// ShouldQueue puts it on the queue (the database queue), so the page doesn't wait for it.
abstract class InAppNotification extends Notification implements ShouldQueue
{
    // Queueable lets Laravel put this notification on the queue.
    use Queueable;

    // $message is the text the user sees. $url is a link inside the app (a path like
    // /listings/5), worked out now so the queued job only carries plain text.
    public function __construct(public string $message, public string $url)
    {
        // Only queue it once the database transaction it was sent from has saved.
        // If the change is rolled back, no notification goes out.
        $this->afterCommit();
    }

    // Where to send it: only the database (in-app). Never 'mail'.
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // What gets saved in the notification's "data" column.
    public function toArray(object $notifiable): array
    {
        return [
            'message' => $this->message,
            'url' => $this->url,
        ];
    }
}
