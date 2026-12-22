<?php

namespace App\Modules\Accounts\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// This file deletes someone's account when they ask for it.
// This is part of their data rights: they can remove everything I hold about them.
class DeleteAccount
{
    /**
     * Delete the user and their personal data.
     * The business profile, allergy profile, listings and board requests (#11) are removed
     * by the database (cascade on delete).
     * Issue #12: their reports and blocks (both ones they made and ones against them) are also
     * removed by cascade. Audit log entries are kept: the database just empties the link to
     * this user, so the audit log shows "deleted user".
     * Notifications aren't linked that way, so I delete them myself.
     * Issue #21: the database removes the photo rows with the listings, but the photo
     * files are on disk, so I delete each listing's photo folder myself.
     */
    // $user is the person deleting their account.
    public function handle(User $user): void
    {
        // Issue #21: note which listings they have before they're deleted, to find their photo folders.
        $listingIds = $user->listings()->pluck('id');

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

        // Issue #21: now the account is gone, delete their listings' photo files.
        // This is after the transaction, so the files are only deleted if the account really was.
        foreach ($listingIds as $id) {
            Storage::disk('local')->deleteDirectory('listing-photos/'.$id);
        }
    }
}
