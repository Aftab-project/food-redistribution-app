<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\BusinessProfile;

// This file saves a food business's details: its name and its food business registration number.
class UpdateBusinessProfile
{
    /**
     * Create or update the user's business profile.
     *
     * @param  array{business_name: string, food_business_registration_number: ?string}  $data
     */
    public function handle(User $user, array $data): BusinessProfile
    {
        // If they don't have a business profile yet, make one.
        // If they do, replace the old details with the new ones.
        return $user->businessProfile()->updateOrCreate([], $data);
    }
}
