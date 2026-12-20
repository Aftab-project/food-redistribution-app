<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

// This file handles logging in and logging out.
// It came with Laravel Breeze, the starter kit I used for accounts.
class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        // Show the login page.
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Check the email and password are right (LoginRequest does the checking).
        $request->authenticate();

        // Give them a fresh session, so an old one can't be hijacked.
        $request->session()->regenerate();

        // Send them to the page they were trying to reach, or the dashboard.
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Log them out.
        Auth::guard('web')->logout();

        // Throw away their session.
        $request->session()->invalidate();

        // Make a new security token for forms.
        $request->session()->regenerateToken();

        // Send them back to the home page.
        return redirect('/');
    }
}
