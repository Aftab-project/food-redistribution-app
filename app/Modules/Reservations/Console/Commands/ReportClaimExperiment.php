<?php

namespace App\Modules\Reservations\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): compares reservations created with the portions that existed.
class ReportClaimExperiment extends Command
{
    // The command I type in the terminal. It checks listing 1 unless I say otherwise.
    protected $signature = 'experiment:claims-report {listing=1 : The experiment listing id}';

    // A short description shown in the list of commands.
    protected $description = 'Report reservations created versus portions available';

    public function handle(): int
    {
        // Find the listing I asked about.
        $listingId = (int) $this->argument('listing');
        $listing = DB::table('experiment_claim_listings')->find($listingId);

        // If it doesn't exist, tell me to set it up first and stop.
        if (! $listing) {
            $this->error("Listing {$listingId} does not exist. Run experiment:claims-reset first.");

            return self::FAILURE;
        }

        // Count how many reservations were made for it.
        $reservations = DB::table('experiment_claim_reservations')->where('listing_id', $listingId)->count();
        // Oversold means more reservations than there were portions.
        // This should always be 0 for the safe strategies.
        $oversold = max(0, $reservations - $listing->initial_portions);

        // Print the results, including which claim method was used.
        $this->info('Strategy:              '.config('reservations.claim_strategy'));
        $this->info("Portions available:    {$listing->initial_portions}");
        $this->info("Reservations created:  {$reservations}");
        $this->info("Portions left:         {$listing->portions_left}");
        $this->info("Oversold:              {$oversold}");

        return self::SUCCESS;
    }
}
