<?php

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

// Issue #8: many separate PHP processes reserve the same REAL listing at the same moment.
// The safe methods must never give out more portions than there are.
//
// Like ClaimConcurrencyTest (#3), this uses a second connection ("direct") that saves straight
// away, because the normal test transaction can't be seen by other processes. It cleans up after.

// Before each test: set up the "direct" connection, 25 users and one listing with 10 portions.
beforeEach(function () {
    config(['database.connections.direct' => config('database.connections.pgsql')]);
    $this->direct = DB::connection('direct');

    $this->donor = User::factory()->connection('direct')->create();
    $this->claimers = User::factory()->count(25)->connection('direct')->create();
    $this->listing = Listing::factory()->connection('direct')->create(['user_id' => $this->donor->id, 'portions' => 10]);
});

// After each test: delete the users. Their listings and reservations are deleted with them (cascade).
afterEach(function () {
    $this->direct->table('users')->whereIn('id', $this->claimers->pluck('id')->push($this->donor->id))->delete();
});

// 25 processes each try to reserve 1 portion of a 10-portion listing at once.
it('never gives out more portions than the listing has', function (string $strategy) {
    // Every process waits until this time, then claims, so the claims overlap.
    $startAt = microtime(true) + 3;

    $results = Process::pool(function (Pool $pool) use ($strategy, $startAt) {
        foreach ($this->claimers as $claimer) {
            $pool->path(base_path())
                ->env(['CLAIM_STRATEGY' => $strategy])
                ->command([PHP_BINARY, __DIR__.'/Support/claim.php', (string) $this->listing->id, (string) $claimer->id, (string) $startAt]);
        }
    })->start()->wait();

    // Every claim process must finish without crashing.
    foreach ($results as $result) {
        expect($result->successful())->toBeTrue($result->errorOutput());
    }

    // Exactly 10 reservations, 0 portions left, never negative.
    $reserved = $this->direct->table('reservations')->where('listing_id', $this->listing->id)->sum('portions');
    $left = $this->direct->table('listings')->where('id', $this->listing->id)->value('portions');

    expect((int) $reserved)->toBe(10)
        ->and($left)->toBe(0);
})->with(['atomic', 'lock']);
