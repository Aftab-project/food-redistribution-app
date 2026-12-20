<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

// This file sends another "verify your email" link when someone asks for one.
// It came with Laravel Breeze.
class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        // If their email is already verified, there's nothing to send, so move on.
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Send a new link.
        $request->user()->sendEmailVerificationNotification();

        // Go back with a message saying the link was sent.
        return back()->with('status', 'verification-link-sent');
    }
}
