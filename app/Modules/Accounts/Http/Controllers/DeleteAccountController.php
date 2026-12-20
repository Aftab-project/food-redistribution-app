<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\DeleteAccount;
use App\Modules\Accounts\Http\Requests\DeleteAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class DeleteAccountController extends Controller
{
    /**
     * Delete the logged-in user's account after they confirm their password, then log them out.
     */
    public function __invoke(DeleteAccountRequest $request, DeleteAccount $action): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $action->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
