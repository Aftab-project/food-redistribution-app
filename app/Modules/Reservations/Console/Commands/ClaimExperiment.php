<?php

namespace App\Modules\Reservations\Console\Commands;

use App\Modules\Reservations\Services\ClaimService;
use Illuminate\Console\Command;

// Experiment only (issue #3): makes one claim from the command line.
// The Pest concurrency test starts many of these at once.
class ClaimExperiment extends Command
{
    protected $signature = 'experiment:claim
        {listing : The experiment listing id}
        {user : The user id making the claim}
        {--start-at= : Wait until this Unix time (with decimals) before claiming, so many claims start together}';

    protected $description = 'Claim one portion of an experiment listing';

    public function handle(ClaimService $claims): int
    {
        $startAt = (float) $this->option('start-at');

        // Wait until the shared start time.
        while (microtime(true) < $startAt) {
            usleep(1000);
        }

        $result = $claims->claim((int) $this->argument('listing'), (int) $this->argument('user'));

        $this->line($result->succeeded ? "Reserved: {$result->reservationId}" : "Failed: {$result->reason}");

        return self::SUCCESS;
    }
}
