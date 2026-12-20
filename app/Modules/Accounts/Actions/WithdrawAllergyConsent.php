<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;

// This file runs when someone withdraws their consent.
// Their saved allergy information is deleted straight away.
class WithdrawAllergyConsent
{
    // $user is the person withdrawing consent.
    public function handle(User $user): void
    {
        // Delete their allergy profile from the database.
        // If they didn't have one, this simply does nothing.
        $user->allergyProfile()->delete();
    }
}
