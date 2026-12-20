<?php

namespace App\Modules\Reservations\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): compares reservations created with the portions that existed.
class ReportClaimExperiment extends Command
{
    protected $signature = 'experiment:claims-report {listing=1 : The experiment listing id}';

    protected $description = 'Report reservations created versus portions available';

    public function handle(): int
    {
        $listingId = (int) $this->argument('listing');
        $listing = DB::table('experiment_claim_listings')->find($listingId);

        if (! $listing) {
            $this->error("Listing {$listingId} does not exist. Run experiment:claims-reset first.");

            return self::FAILURE;
        }

        $reservations = DB::table('experiment_claim_reservations')->where('listing_id', $listingId)->count();
        $oversold = max(0, $reservations - $listing->initial_portions);

        $this->info('Strategy:              '.config('reservations.claim_strategy'));
        $this->info("Portions available:    {$listing->initial_portions}");
        $this->info("Reservations created:  {$reservations}");
        $this->info("Portions left:         {$listing->portions_left}");
        $this->info("Oversold:              {$oversold}");

        return self::SUCCESS;
    }
}
