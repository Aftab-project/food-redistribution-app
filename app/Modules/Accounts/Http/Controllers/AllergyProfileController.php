<?php

namespace App\Modules\Accounts\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounts\Actions\SaveAllergyProfile;
use App\Modules\Accounts\Actions\WithdrawAllergyConsent;
use App\Modules\Accounts\Http\Requests\SaveAllergyProfileRequest;
use App\Support\Allergen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// This file handles the "Allergy profile" page.
// The page always shows the logged-in person's own profile,
// so there's no way to open someone else's.
class AllergyProfileController extends Controller
{
    // This runs when someone opens the allergy profile page.
    public function show(Request $request): View
    {
        // Check the permission rules first. You can only see your own.
        Gate::authorize('manageAllergyProfile', $request->user());

        // Show the page with:
        //  - all 14 allergen groups, for the tick boxes
        //  - their saved profile, if they have one (so their boxes are already ticked)
        return view('accounts::allergy-profile', [
            'allergens' => Allergen::cases(),
            'profile' => $request->user()->allergyProfile,
        ]);
    }

    // This runs when they press "Save".
    // Before it gets here, SaveAllergyProfileRequest has already checked
    // that they ticked the consent box and at least one real allergen.
    public function update(SaveAllergyProfileRequest $request, SaveAllergyProfile $action): RedirectResponse
    {
        // Save their allergens and the time they gave consent.
        $action->handle($request->user(), $request->validated('allergens'));

        // Go back to the page with a "Saved." message.
        return redirect()->route('allergy-profile.show')->with('status', 'allergy-profile-saved');
    }

    // This runs when they press "Withdraw consent and delete".
    public function destroy(Request $request, WithdrawAllergyConsent $action): RedirectResponse
    {
        // Check the permission rules first. You can only withdraw your own.
        Gate::authorize('manageAllergyProfile', $request->user());

        // Delete their allergy information straight away.
        $action->handle($request->user());

        // Go back to the page with a message saying it's been deleted.
        return redirect()->route('allergy-profile.show')->with('status', 'allergy-consent-withdrawn');
    }
}
