<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\UpdateBusinessProfile;
use App\Modules\Accounts\Http\Requests\UpdateBusinessProfileRequest;
use Illuminate\Http\RedirectResponse;

class BusinessProfileController extends Controller
{
    public function update(UpdateBusinessProfileRequest $request, UpdateBusinessProfile $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return redirect()->route('profile.edit')->with('status', 'business-profile-updated');
    }
}
