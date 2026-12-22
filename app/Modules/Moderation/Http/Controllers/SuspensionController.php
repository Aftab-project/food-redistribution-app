<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Moderation\Actions\LiftSuspension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

// Issue #12: the "Lift suspension" button on the admin's "Manage users" page.
// Only admins, and only for someone who is suspended (UserPolicy::liftSuspension).
class SuspensionController extends Controller
{
    public function destroy(Request $request, User $user, LiftSuspension $action): RedirectResponse
    {
        Gate::authorize('liftSuspension', $user);

        $action->handle($user, $request->user());

        return redirect()->route('admin.users.index')->with('status', "Suspension lifted for {$user->name}.");
    }
}
