<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class DeleteAccount
{
    /**
     * Delete the user and their personal data.
     * The business profile and allergy profile are removed by the database (cascade on delete).
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Saved sessions hold the user's IP address and browser.
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $user->delete();
        });
    }
}
