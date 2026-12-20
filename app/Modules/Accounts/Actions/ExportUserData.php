<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;

// This file collects everything I hold about one person, so they can download it.
// This is part of their data rights under UK GDPR.
class ExportUserData
{
    /**
     * Everything we hold about this one user, ready to save as JSON.
     * When later modules add personal data (listings, reservations, allergy profile), add it here.
     */
    // $user is the person asking for their data.
    public function handle(User $user): array
    {
        // Get their business profile (this is empty if they're not a food business).
        $profile = $user->businessProfile;

        // Get their allergy profile (this is empty if they never gave consent).
        $allergies = $user->allergyProfile;

        // Put it all together in one list.
        return [
            // When the download was made.
            'exported_at' => now()->toIso8601String(),

            // Their basic account details.
            // I leave out the password on purpose, because it should never leave the database.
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

            // Their business details, if they have any.
            // If they don't, this is just empty (null).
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
