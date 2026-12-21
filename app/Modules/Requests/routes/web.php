<?php

use App\Modules\Requests\Http\Controllers\FoodRequestController;
use Illuminate\Support\Facades\Route;

// Issue #11: the community request board. Every route needs a logged-in user;
// FoodRequestPolicy (checked in the controller and form request) decides the rest.
Route::middleware('auth')->group(function () {
    // The board. throttle:60,1 stops anyone flooding postcodes.io, like search.
    Route::get('/requests', [FoodRequestController::class, 'index'])->middleware('throttle:60,1,requests-board')->name('requests.index');

    // The "Ask for food" form, and saving it.
    // throttle:5,1440 means each person can post at most 5 requests a day (1440 minutes).
    // The last part ("requests-post") gives these limits their own counter, so viewing other
    // pages doesn't use up the posting allowance.
    Route::get('/requests/create', [FoodRequestController::class, 'create'])->name('requests.create');
    Route::post('/requests', [FoodRequestController::class, 'store'])->middleware('throttle:5,1440,requests-post')->name('requests.store');

    // Closing and deleting their own request.
    Route::patch('/requests/{foodRequest}/close', [FoodRequestController::class, 'close'])->name('requests.close');
    Route::delete('/requests/{foodRequest}', [FoodRequestController::class, 'destroy'])->name('requests.destroy');
});
