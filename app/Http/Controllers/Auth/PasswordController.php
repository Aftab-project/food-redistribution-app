<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

// This file lets a logged-in person change their password from the profile page.
// It came with Laravel Breeze.
class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        // Check they typed their current password correctly,
        // and a strong new password typed twice the same.
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        // Save the new password, scrambled.
        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Go back with a "Saved." message.
        return back()->with('status', 'password-updated');
    }
}
