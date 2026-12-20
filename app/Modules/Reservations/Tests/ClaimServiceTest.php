<?php

use App\Modules\Reservations\Services\ClaimService;
use Illuminate\Support\Facades\DB;

// Experiment only (issue #3): checks each claim strategy one claim at a time.

beforeEach(function () {
    $this->artisan('experiment:claims-reset', ['listing' => 1, '--portions' => 2]);
});

it('creates a reservation and takes one portion', function (string $strategy) {
    $result = (new ClaimService($strategy))->claim(1, 42);

    expect($result->succeeded)->toBeTrue()
        ->and(DB::table('experiment_claim_reservations')->find($result->reservationId)->user_id)->toBe(42)
        ->and(DB::table('experiment_claim_listings')->find(1)->portions_left)->toBe(1);
})->with(['naive', 'lock', 'atomic']);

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

it('refuses a claim for a listing that does not exist', function (string $strategy) {
    $result = (new ClaimService($strategy))->claim(999, 1);

    expect($result->succeeded)->toBeFalse()
        ->and($result->reason)->toBe(ClaimService::NOT_FOUND);
})->with(['naive', 'lock', 'atomic']);

it('uses the atomic strategy by default', function () {
    expect(config('reservations.claim_strategy'))->toBe('atomic');
});

it('rejects an unknown strategy', function () {
    (new ClaimService('magic'))->claim(1, 1);
})->throws(InvalidArgumentException::class);

it('does not have the claim endpoint outside the local environment', function () {
    $this->postJson('/experiment/claims/1', ['user_id' => 1])->assertNotFound();
});

it('reports reservations created against portions available', function () {
    (new ClaimService('atomic'))->claim(1, 1);

    $this->artisan('experiment:claims-report', ['listing' => 1])
        ->expectsOutputToContain('Portions available:    2')
        ->expectsOutputToContain('Reservations created:  1')
        ->expectsOutputToContain('Oversold:              0')
        ->assertSuccessful();
});

it('resets a listing and clears its reservations', function () {
    (new ClaimService('atomic'))->claim(1, 1);

    $this->artisan('experiment:claims-reset', ['listing' => 1, '--portions' => 5])->assertSuccessful();

    expect(DB::table('experiment_claim_listings')->find(1)->portions_left)->toBe(5)
        ->and(DB::table('experiment_claim_reservations')->count())->toBe(0);
});
