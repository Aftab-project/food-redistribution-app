<?php

use App\Modules\Listings\Http\Controllers\ListingController;
use App\Modules\Listings\Http\Controllers\ListingPhotoController;
use Illuminate\Support\Facades\Route;

// Issue #6: listings. Every route needs a logged-in user;
// ListingPolicy (checked in the controller and form requests) decides the rest.
Route::middleware('auth')->group(function () {
    // The "My listings" page.
    Route::get('/my-listings', [ListingController::class, 'mine'])->name('listings.mine');

    // The "List food" form, and saving it.
    // throttle:10,60 means each person can post at most 10 listings an hour (stops spam).
    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->middleware('throttle:10,60')->name('listings.store');

    // A listing's own page, its edit form, saving changes, and withdrawing it.
    Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');
    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::patch('/listings/{listing}/withdraw', [ListingController::class, 'withdraw'])->name('listings.withdraw');

    // Issue #21: one photo of a listing. scopeBindings() means the photo must belong to
    // this listing, otherwise it's "not found".
    Route::get('/listings/{listing}/photos/{photo}', [ListingPhotoController::class, 'show'])
        ->scopeBindings()
        ->name('listings.photos.show');
});
