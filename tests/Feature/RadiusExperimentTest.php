<?php

use App\Console\Commands\RadiusExperiment;
use Database\Seeders\ExperimentListingSeeder;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #2): checks for the PostGIS radius search.

// Adds one listing at the given point.
function addExperimentListing(float $lat, float $lng): int
{
    return DB::table('experiment_listings')->insertGetId([
        'location' => DB::raw("ST_SetSRID(ST_MakePoint({$lng}, {$lat}), 4326)::geography"),
        'expires_at' => now()->addDay(),
        'quantity' => 1,
    ]);
}

// With listings at 500 m, 900 m, 1.5 km and 5 km, a 1 km search finds only the first two,
// nearest first.
it('returns only listings inside the radius, nearest first', function () {
    // Search point: central London. 0.009 degrees of latitude is about 1 km.
    $near = addExperimentListing(51.5074 + 0.0045, -0.1278); // about 500 m away
    $middle = addExperimentListing(51.5074 + 0.0081, -0.1278); // about 900 m away
    addExperimentListing(51.5074 + 0.0135, -0.1278); // about 1.5 km away
    addExperimentListing(51.5074 + 0.0450, -0.1278); // about 5 km away

    $results = app(RadiusExperiment::class)->search(51.5074, -0.1278, 1000);

    expect(array_column($results, 'id'))->toBe([$near, $middle]);

    foreach ($results as $row) {
        expect($row->distance)->toBeLessThanOrEqual(1000);
    }
});

// The seeder makes exactly the number asked for, and none fall outside the London box.
it('seeds the set number of listings inside Greater London', function () {
    config(['experiment.listings' => 200]);

    $this->seed(ExperimentListingSeeder::class);

    $outside = DB::table('experiment_listings')
        ->whereRaw('ST_Y(location::geometry) NOT BETWEEN ? AND ?', [ExperimentListingSeeder::MIN_LAT, ExperimentListingSeeder::MAX_LAT])
        ->orWhereRaw('ST_X(location::geometry) NOT BETWEEN ? AND ?', [ExperimentListingSeeder::MIN_LNG, ExperimentListingSeeder::MAX_LNG])
        ->count();

    expect(DB::table('experiment_listings')->count())->toBe(200)
        ->and($outside)->toBe(0);
});

// The command prints the median and p95 times.
it('prints the median and p95 times', function () {
    addExperimentListing(51.5074, -0.1278);

    $this->artisan('experiment:radius', ['--runs' => 5])
        ->expectsOutputToContain('Median:')
        ->expectsOutputToContain('p95:')
        ->assertSuccessful();
});

// The location column has a GiST index.
it('has a GiST index on the location', function () {
    $index = DB::selectOne("SELECT indexdef FROM pg_indexes WHERE indexname = 'experiment_listings_location_gist'");

    expect($index->indexdef)->toContain('USING gist');
});
