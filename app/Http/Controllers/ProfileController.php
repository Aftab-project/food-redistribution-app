<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

// This file handles the profile page, where people change their name and email.
// It came with Laravel Breeze.
class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        // Show the profile page with their details filled in.
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // Put the new name and email onto their account (only these two can be changed here).
        $request->user()->fill($request->validated());

        // If they changed their email, they need to verify the new one.
        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        // Save the changes.
        $request->user()->save();

        // Go back to the profile page with a "Saved." message.
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }
}
