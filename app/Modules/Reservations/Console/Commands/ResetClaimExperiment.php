<?php

namespace App\Modules\Reservations\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): sets a listing back to a number of portions
// and deletes its reservations, ready for the next run.
class ResetClaimExperiment extends Command
{
    protected $signature = 'experiment:claims-reset
        {listing=1 : The experiment listing id}
        {--portions=10 : How many portions the listing starts with}';

    protected $description = 'Reset an experiment listing to a set number of portions';

    public function handle(): int
    {
        $listingId = (int) $this->argument('listing');
        $portions = (int) $this->option('portions');

        DB::table('experiment_claim_reservations')->where('listing_id', $listingId)->delete();

        DB::table('experiment_claim_listings')->updateOrInsert(
            ['id' => $listingId],
            ['initial_portions' => $portions, 'portions_left' => $portions],
        );

        $this->info("Listing {$listingId} now has {$portions} portions and no reservations.");

        return self::SUCCESS;
    }
}
