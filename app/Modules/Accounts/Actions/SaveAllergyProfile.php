<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\AllergyProfile;

// This file saves a person's allergy profile.
// It only runs after the form has been checked (in SaveAllergyProfileRequest),
// so by now I know they ticked the consent box.
class SaveAllergyProfile
{
    // $user is the person saving, and $allergens is the list they ticked.
    public function handle(User $user, array $allergens): AllergyProfile
    {
        // If they don't have an allergy profile yet, make one.
        // If they do, replace it with the new choices.
        return $user->allergyProfile()->updateOrCreate([], [
            // Remove any repeats and save the list in a tidy order.
            'allergens' => array_values(array_unique($allergens)),

            // Record the date and time they gave consent.
            // They tick the box every time they save, so this is always the latest consent.
            'consented_at' => now(),
        ]);
    }
}
