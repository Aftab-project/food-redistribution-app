<?php

use App\Modules\Reservations\Http\Controllers\ClaimExperimentController;
use App\Modules\Reservations\Http\Controllers\ReservationController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Issue #8: reservations. Every route needs a logged-in user;
// ReservationPolicy (checked in the controller and form request) decides the rest.
Route::middleware('auth')->group(function () {
    // The "My reservations" page.
    Route::get('/my-reservations', [ReservationController::class, 'index'])->name('reservations.index');

    // Reserving portions of a listing.
    // throttle:10,60 means each person can make at most 10 reservations an hour (stops people grabbing everything).
    Route::post('/listings/{listing}/reservations', [ReservationController::class, 'store'])
        ->middleware('throttle:10,60')
        ->name('reservations.store');

    // Changing a reservation's state.
    Route::patch('/reservations/{reservation}/confirm', [ReservationController::class, 'confirm'])->name('reservations.confirm');
    Route::patch('/reservations/{reservation}/collect', [ReservationController::class, 'collect'])->name('reservations.collect');
    Route::patch('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
});

// Experiment only (issue #3): the claim endpoint for the k6 load test.
// It only exists when APP_ENV=local, and skips the CSRF check so k6 can call it.
if (app()->environment('local')) {
    // The address k6 sends claims to. {listing} must be a number.
    Route::post('/experiment/claims/{listing}', ClaimExperimentController::class)
        ->whereNumber('listing')
        ->withoutMiddleware(PreventRequestForgery::class);
}
