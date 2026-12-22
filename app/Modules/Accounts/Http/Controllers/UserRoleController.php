<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounts\Actions\ChangeRole;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Accounts\Http\Requests\ChangeRoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Admin only: list users and change their role.
 */
class UserRoleController extends Controller
{
    // This runs when an admin opens the "Manage users" page.
    public function index(): View
    {
        // Check the permission rules first. Only admins can see this page.
        Gate::authorize('viewAny', User::class);

        // Show the page with:
        //  - the users in name order, 25 to a page
        //  - all four roles, for the drop-down list
        return view('accounts::admin.users', [
            'users' => User::orderBy('name')->paginate(25),
            'roles' => Role::cases(),
        ]);
    }

    // This runs when an admin picks a new role for someone and presses "Save".
    // Before it gets here, ChangeRoleRequest has already checked
    // that they're an admin and that the role is a real one.
    public function update(ChangeRoleRequest $request, User $user, ChangeRole $action): RedirectResponse
    {
        // Give the person their new role.
        // Issue #12: the admin is passed in too, for the audit log.
        $action->handle($user, Role::from($request->validated('role')), $request->user());

        // Go back to the list with a message saying whose role changed.
        return redirect()->route('admin.users.index')->with('status', "Role updated for {$user->name}.");
    }
}
