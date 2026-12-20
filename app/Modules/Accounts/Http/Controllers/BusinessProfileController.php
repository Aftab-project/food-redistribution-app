<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\UpdateBusinessProfile;
use App\Modules\Accounts\Http\Requests\UpdateBusinessProfileRequest;
use Illuminate\Http\RedirectResponse;

// This file handles the food business details form on the profile page.
class BusinessProfileController extends Controller
{
    // This runs when a food business presses "Save" on their business details.
    // Before it gets here, UpdateBusinessProfileRequest has already checked
    // that they're allowed to do this and that the details are filled in properly.
    public function update(UpdateBusinessProfileRequest $request, UpdateBusinessProfile $action): RedirectResponse
    {
        // Save the business name and registration number.
        $action->handle($request->user(), $request->validated());

        // Go back to the profile page with a "Saved." message.
        return redirect()->route('profile.edit')->with('status', 'business-profile-updated');
    }
}
