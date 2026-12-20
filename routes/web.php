<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// The home page.
Route::get('/', function () {
    return view('welcome');
});

// The dashboard. Only for people who are logged in and have verified their email.
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// The profile page, and saving it. Only for logged-in people.
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Deleting an account is handled by the Accounts module (app/Modules/Accounts/routes/web.php).
});

// Load the login, sign-up and password pages from routes/auth.php.
require __DIR__.'/auth.php';
