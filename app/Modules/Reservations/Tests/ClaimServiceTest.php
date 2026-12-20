<?php

use App\Modules\Reservations\Services\ClaimService;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): checks each claim strategy one claim at a time.

// Before each test: reset listing 1 to 2 portions with no reservations.
beforeEach(function () {
    $this->artisan('experiment:claims-reset', ['listing' => 1, '--portions' => 2]);
});

// One claim makes a reservation for the right user and leaves 1 portion. Checked for all three methods.
it('creates a reservation and takes one portion', function (string $strategy) {
    $result = (new ClaimService($strategy))->claim(1, 42);

    expect($result->succeeded)->toBeTrue()
        ->and(DB::table('experiment_claim_reservations')->find($result->reservationId)->user_id)->toBe(42)
        ->and(DB::table('experiment_claim_listings')->find(1)->portions_left)->toBe(1);
})->with(['naive', 'lock', 'atomic']);

// Two people take both portions. The third claim is refused and nothing goes below 0.
it('refuses a claim when no portions are left', function (string $strategy) {
    $claims = new ClaimService($strategy);
    $claims->claim(1, 1);
    $claims->claim(1, 2);

    $result = $claims->claim(1, 3);

    expect($result->succeeded)->toBeFalse()
        ->and($result->reason)->toBe(ClaimService::NONE_LEFT)
        ->and(DB::table('experiment_claim_reservations')->count())->toBe(2)
        ->and(DB::table('experiment_claim_listings')->find(1)->portions_left)->toBe(0);
})->with(['naive', 'lock', 'atomic']);

// Claiming a listing that doesn't exist is refused.
it('refuses a claim for a listing that does not exist', function (string $strategy) {
    $result = (new ClaimService($strategy))->claim(999, 1);

    expect($result->succeeded)->toBeFalse()
        ->and($result->reason)->toBe(ClaimService::NOT_FOUND);
})->with(['naive', 'lock', 'atomic']);

// The atomic method is the default.
it('uses the atomic strategy by default', function () {
    expect(config('reservations.claim_strategy'))->toBe('atomic');
});

// A claim method that doesn't exist stops with an error.
it('rejects an unknown strategy', function () {
    (new ClaimService('magic'))->claim(1, 1);
})->throws(InvalidArgumentException::class);

// The experiment address doesn't exist when the tests run (they don't run as "local").
it('does not have the claim endpoint outside the local environment', function () {
    $this->postJson('/experiment/claims/1', ['user_id' => 1])->assertNotFound();
});

// The report command shows the right numbers after one claim.
it('reports reservations created against portions available', function () {
    (new ClaimService('atomic'))->claim(1, 1);

    $this->artisan('experiment:claims-report', ['listing' => 1])
        ->expectsOutputToContain('Portions available:    2')
        ->expectsOutputToContain('Reservations created:  1')
        ->expectsOutputToContain('Oversold:              0')
        ->assertSuccessful();
});

// The reset command sets the portions back and removes the reservations.
it('resets a listing and clears its reservations', function () {
    (new ClaimService('atomic'))->claim(1, 1);

    $this->artisan('experiment:claims-reset', ['listing' => 1, '--portions' => 5])->assertSuccessful();

    expect(DB::table('experiment_claim_listings')->find(1)->portions_left)->toBe(5)
        ->and(DB::table('experiment_claim_reservations')->count())->toBe(0);
});
