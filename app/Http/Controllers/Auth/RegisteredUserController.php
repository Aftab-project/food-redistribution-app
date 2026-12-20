<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\RegisterUser;
use App\Modules\Accounts\Http\Requests\RegisterRequest;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

// This file handles the sign-up page. It came with Laravel Breeze,
// but I changed it to use my own Accounts module.
class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        // Show the sign-up page.
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     * Validation (including the role and the 18+ tick box) is in RegisterRequest,
     * and the user is created by the RegisterUser action in the Accounts module.
     */
    public function store(RegisterRequest $request, RegisterUser $registerUser): RedirectResponse
    {
        // Make the new account from the checked form.
        $user = $registerUser->handle($request->validated());

        // Let the rest of the app know someone signed up (this sends the verify email link).
        event(new Registered($user));

        // Log them in straight away.
        Auth::login($user);

        // Take them to their dashboard.
        return redirect(route('dashboard', absolute: false));
    }
}
