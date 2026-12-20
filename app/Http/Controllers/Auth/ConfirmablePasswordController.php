<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// This file asks a logged-in person to type their password again
// before they can do something sensitive. It came with Laravel Breeze.
class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        // Show the "confirm your password" page.
        return view('auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     */
    public function store(Request $request): RedirectResponse
    {
        // Check the password they typed matches their account.
        // If it doesn't, show an error.
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        // Remember the time they confirmed it, so they aren't asked again straight away.
        $request->session()->put('auth.password_confirmed_at', time());

        // Send them on to the page they were trying to reach.
        return redirect()->intended(route('dashboard', absolute: false));
    }
}
