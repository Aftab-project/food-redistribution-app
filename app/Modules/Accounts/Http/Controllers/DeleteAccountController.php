<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\DeleteAccount;
use App\Modules\Accounts\Http\Requests\DeleteAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

// This file handles the "Delete account" button on the profile page.
class DeleteAccountController extends Controller
{
    /**
     * Delete the logged-in user's account after they confirm their password, then log them out.
     */
    public function __invoke(DeleteAccountRequest $request, DeleteAccount $action): RedirectResponse
    {
        // Remember who they are before logging them out.
        $user = $request->user();

        // Log them out.
        Auth::logout();

        // Delete their account and personal data.
        $action->handle($user);

        // Throw away their old session and make a fresh security token,
        // so nothing from the deleted account can be reused.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Send them back to the home page.
        return redirect('/');
    }
}
