<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;

class ExportUserData
{
    /**
     * Everything we hold about this one user, ready to save as JSON.
     * When later modules add personal data (listings, reservations, allergy profile), add it here.
     */
    public function handle(User $user): array
    {
        $profile = $user->businessProfile;

        // Get their allergy profile (this is empty if they never gave consent).
        $allergies = $user->allergyProfile;

        return [
            'exported_at' => now()->toIso8601String(),
            'account' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                'age_confirmed_at' => $user->age_confirmed_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'updated_at' => $user->updated_at?->toIso8601String(),
            ],
            'business_profile' => $profile ? [
                'business_name' => $profile->business_name,
                'food_business_registration_number' => $profile->food_business_registration_number,
                'created_at' => $profile->created_at?->toIso8601String(),
                'updated_at' => $profile->updated_at?->toIso8601String(),
            ] : null,

            // Issue #5: their allergy profile and the date they gave consent.
            // If they haven't saved one (or withdrew consent), this is just empty (null).
            'allergy_profile' => $allergies ? [
                'allergens' => $allergies->allergens,
                'consented_at' => $allergies->consented_at->toIso8601String(),
            ] : null,
        ];
    }
}
