<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Experiment only (issue #2): times an ST_DWithin radius search
 * and prints the median and p95 time in milliseconds.
 */
class RadiusExperiment extends Command
{
    // The command I type in the terminal, with the search details I can change.
    // If I don't give them, it uses central London, 2 km and 100 runs.
    protected $signature = 'experiment:radius
        {--lat=51.5074 : Latitude of the search point (default: central London)}
        {--lng=-0.1278 : Longitude of the search point}
        {--radius=2000 : Search radius in metres}
        {--runs=100 : How many times to repeat the query}';

    // A short description shown in the list of commands.
    protected $description = 'Benchmark the PostGIS radius search on experiment_listings';

    public function handle(): int
    {
        // Read the search details I typed, as numbers.
        $lat = (float) $this->option('lat');
        $lng = (float) $this->option('lng');
        $radius = (float) $this->option('radius');
        // Always do at least one run.
        $runs = max(1, (int) $this->option('runs'));

        // A list to keep how long each search took.
        $times = [];
        // How many listings the search found.
        $found = 0;

        // Repeat the search as many times as I asked.
        for ($i = 0; $i < $runs; $i++) {
            // Note the exact time before the search.
            $start = hrtime(true);
            // Run the search and count what it found.
            $found = count($this->search($lat, $lng, $radius));
            // Work out how long it took and add it to the list.
            $times[] = (hrtime(true) - $start) / 1_000_000; // nanoseconds to milliseconds
        }

        // Put the times in order from fastest to slowest, so I can pick out the median and p95.
        sort($times);

        // Print the results: how many listings are in the table, how many were found,
        // and the median (middle) and p95 times.
        $this->info('Rows in table:   '.DB::table('experiment_listings')->count());
        $this->info("Listings found:  {$found}");
        $this->info("Runs:            {$runs}");
        $this->info('Median:          '.round($this->percentile($times, 50), 2).' ms');
        $this->info('p95:             '.round($this->percentile($times, 95), 2).' ms');

        return self::SUCCESS;
    }

    /**
     * Listings within $radius metres of the point, nearest first.
     */
    public function search(float $lat, float $lng, float $radius): array
    {
        // The search itself, written in SQL.
        // ST_DWithin finds listings within the radius, and uses the GiST index to do it quickly.
        // ST_Distance works out how far away each one is, so I can sort nearest first.
        // The ? marks are filled in safely with the longitude, latitude and radius.
        return DB::select('
            SELECT id, ST_Distance(location, point.geog) AS distance
            FROM experiment_listings,
                 (SELECT ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography AS geog) AS point
            WHERE ST_DWithin(location, point.geog, ?)
            ORDER BY distance
        ', [$lng, $lat, $radius]);
    }

    /**
     * Nearest-rank percentile of a sorted list, e.g. 95 for p95.
     */
    private function percentile(array $sorted, int $percent): float
    {
        // Work out which place in the sorted list is the percentile.
        // For p95 with 100 times, that's the 95th one.
        $index = (int) ceil($percent / 100 * count($sorted)) - 1;

        // Hand back the time at that place.
        return $sorted[max(0, $index)];
    }
}
