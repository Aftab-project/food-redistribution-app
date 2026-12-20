<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Experiment only (issue #2): fills experiment_listings with random listings
 * across Greater London. The number comes from config('experiment.listings').
 */
class ExperimentListingSeeder extends Seeder
{
    // A rough box around Greater London.
    public const MIN_LAT = 51.28;

    public const MAX_LAT = 51.70;

    public const MIN_LNG = -0.51;

    public const MAX_LNG = 0.33;

    public function run(): void
    {
        $count = config('experiment.listings');

        // Start empty so each run has exactly $count rows.
        DB::table('experiment_listings')->truncate();

        // Let PostgreSQL make all the rows in one statement, which is much faster than a PHP loop.
        DB::insert('
            INSERT INTO experiment_listings (location, expires_at, quantity)
            SELECT
                ST_SetSRID(ST_MakePoint(? + random() * ?, ? + random() * ?), 4326)::geography,
                now() + random() * interval \'7 days\',
                1 + floor(random() * 10)::int
            FROM generate_series(1, ?)
        ', [
            self::MIN_LNG, self::MAX_LNG - self::MIN_LNG,
            self::MIN_LAT, self::MAX_LAT - self::MIN_LAT,
            $count,
        ]);

        // Update the table statistics so the query planner knows the new size.
        DB::statement('ANALYZE experiment_listings');

        $this->command?->info("Created {$count} experiment listings.");
    }
}
