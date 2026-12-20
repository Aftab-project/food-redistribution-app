<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use App\Modules\Accounts\Models\BusinessProfile;

class UpdateBusinessProfile
{
    /**
     * Create or update the user's business profile.
     *
     * @param  array{business_name: string, food_business_registration_number: ?string}  $data
     */
    public function handle(User $user, array $data): BusinessProfile
    {
        return $user->businessProfile()->updateOrCreate([], $data);
    }
}
