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
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('accounts::admin.users', [
            'users' => User::orderBy('name')->paginate(25),
            'roles' => Role::cases(),
        ]);
    }

    public function update(ChangeRoleRequest $request, User $user, ChangeRole $action): RedirectResponse
    {
        $action->handle($user, Role::from($request->validated('role')));

        return redirect()->route('admin.users.index')->with('status', "Role updated for {$user->name}.");
    }
}
