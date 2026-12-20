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
    protected $signature = 'experiment:radius
        {--lat=51.5074 : Latitude of the search point (default: central London)}
        {--lng=-0.1278 : Longitude of the search point}
        {--radius=2000 : Search radius in metres}
        {--runs=100 : How many times to repeat the query}';

    protected $description = 'Benchmark the PostGIS radius search on experiment_listings';

    public function handle(): int
    {
        $lat = (float) $this->option('lat');
        $lng = (float) $this->option('lng');
        $radius = (float) $this->option('radius');
        $runs = max(1, (int) $this->option('runs'));

        $times = [];
        $found = 0;

        for ($i = 0; $i < $runs; $i++) {
            $start = hrtime(true);
            $found = count($this->search($lat, $lng, $radius));
            $times[] = (hrtime(true) - $start) / 1_000_000; // nanoseconds to milliseconds
        }

        sort($times);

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
        $index = (int) ceil($percent / 100 * count($sorted)) - 1;

        return $sorted[max(0, $index)];
    }
}
