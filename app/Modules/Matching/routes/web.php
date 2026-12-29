<?php

use App\Modules\Matching\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// Issue #7: the "Find food" search. Both pages need a logged-in user.
Route::middleware('auth')->group(function () {
    // The search form, with every available listing in a grid (browsing, before they've searched).
    Route::get('/search', [SearchController::class, 'index'])->name('search.index');

    // The results. throttle:60,1 means at most 60 searches a minute per person,
    // so nobody can flood postcodes.io or the database.
    Route::get('/search/results', [SearchController::class, 'results'])->middleware('throttle:60,1')->name('search.results');
});
