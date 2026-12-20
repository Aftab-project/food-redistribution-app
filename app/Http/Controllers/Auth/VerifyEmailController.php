<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

// This file runs when someone clicks the link in their "verify your email" message.
// It came with Laravel Breeze.
class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        // If they've already verified, just send them on.
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        // Mark their email as verified, and let the rest of the app know.
        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        // Send them to the dashboard with a "verified" note in the address.
        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
