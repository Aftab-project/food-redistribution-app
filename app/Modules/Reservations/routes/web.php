<?php

use App\Modules\Reservations\Http\Controllers\ClaimExperimentController;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

// Experiment only (issue #3): the claim endpoint for the k6 load test.
// It only exists when APP_ENV=local, and skips the CSRF check so k6 can call it.
if (app()->environment('local')) {
    // The address k6 sends claims to. {listing} must be a number.
    Route::post('/experiment/claims/{listing}', ClaimExperimentController::class)
        ->whereNumber('listing')
        ->withoutMiddleware(PreventRequestForgery::class);
}
