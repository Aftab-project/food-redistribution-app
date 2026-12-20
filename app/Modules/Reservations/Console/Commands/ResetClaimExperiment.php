<?php

namespace App\Modules\Reservations\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): sets a listing back to a number of portions
// and deletes its reservations, ready for the next run.
class ResetClaimExperiment extends Command
{
    // The command I type in the terminal. By default it resets listing 1 to 10 portions.
    protected $signature = 'experiment:claims-reset
        {listing=1 : The experiment listing id}
        {--portions=10 : How many portions the listing starts with}';

    // A short description shown in the list of commands.
    protected $description = 'Reset an experiment listing to a set number of portions';

    public function handle(): int
    {
        // Read which listing and how many portions I asked for.
        $listingId = (int) $this->argument('listing');
        $portions = (int) $this->option('portions');

        // Delete all the reservations from the last run.
        DB::table('experiment_claim_reservations')->where('listing_id', $listingId)->delete();

        // Set the listing back to the starting portions.
        // If the listing doesn't exist yet, make it.
        DB::table('experiment_claim_listings')->updateOrInsert(
            ['id' => $listingId],
            ['initial_portions' => $portions, 'portions_left' => $portions],
        );

        // Tell me it's ready.
        $this->info("Listing {$listingId} now has {$portions} portions and no reservations.");

        return self::SUCCESS;
    }
}
