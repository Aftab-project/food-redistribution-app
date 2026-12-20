<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

// This file deletes someone's account when they ask for it.
// This is part of their data rights: they can remove everything I hold about them.
class DeleteAccount
{
    /**
     * Delete the user and their personal data.
     * The business profile, allergy profile and listings are removed by the database (cascade on delete).
     * Notifications aren't linked that way, so I delete them myself.
     */
    // $user is the person deleting their account.
    public function handle(User $user): void
    {
        // Do all the deleting together. If one step fails, none of it happens,
        // so I never end up with half an account left behind.
        DB::transaction(function () use ($user) {
            // Saved sessions hold the user's IP address and browser.
            DB::table('sessions')->where('user_id', $user->id)->delete();

            // Remove any "reset my password" links they asked for.
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            // Issue #10: delete their in-app notifications.
            $user->notifications()->delete();

            // Finally, delete the account itself.
            $user->delete();
        });
    }
}
