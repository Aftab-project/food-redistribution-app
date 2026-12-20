<?php

use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

// Experiment only (issue #3): many separate PHP processes claim the same listing
// at the same moment, to check the safe strategies never give out too many portions.
//
// Each test normally runs inside a transaction that is rolled back, which other
// processes cannot see. So these tests use a second connection ("direct") that
// saves straight away, and clean up after themselves.

// The listing starts with 10 portions, and 25 people try to claim them.
const PORTIONS = 10;
const CLAIMERS = 25;

// Before each test: set up the "direct" connection and make a listing with 10 portions.
beforeEach(function () {
    config(['database.connections.direct' => config('database.connections.pgsql')]);

    $this->direct = DB::connection('direct');
    $this->direct->table('experiment_claim_listings')->delete();
    $this->direct->table('experiment_claim_listings')->insert([
        'id' => 1, 'initial_portions' => PORTIONS, 'portions_left' => PORTIONS,
    ]);
});

// After each test: delete the test listing, so nothing is left behind.
afterEach(function () {
    $this->direct->table('experiment_claim_listings')->delete(); // also deletes reservations (cascade)
});

// 25 separate processes claim at once. The lock and atomic methods must give out exactly 10.
it('never gives out more portions than exist', function (string $strategy) {
    // Every process waits until this time, then claims, so the claims overlap.
    $startAt = microtime(true) + 3;

    // Start 25 claims as separate programs, each as a different user,
    // all using the same claim method and the same start time.
    $results = Process::pool(function (Pool $pool) use ($strategy, $startAt) {
        foreach (range(1, CLAIMERS) as $userId) {
            $pool->path(base_path())
                ->env(['CLAIM_STRATEGY' => $strategy])
                ->command([PHP_BINARY, 'artisan', 'experiment:claim', '1', (string) $userId, "--start-at={$startAt}"]);
        }
    })->start()->wait();

    // Every claim program must finish without crashing.
    foreach ($results as $result) {
        expect($result->successful())->toBeTrue($result->errorOutput());
    }

    // Count the reservations made and the portions left.
    $reservations = $this->direct->table('experiment_claim_reservations')->count();
    $portionsLeft = $this->direct->table('experiment_claim_listings')->where('id', 1)->value('portions_left');

    // 25 people claimed 10 portions: exactly 10 reservations, none left, never negative.
    expect($reservations)->toBe(PORTIONS)
        ->and($portionsLeft)->toBe(0);
})->with(['lock', 'atomic']);
