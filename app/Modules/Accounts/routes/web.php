<?php

use App\Modules\Accounts\Http\Controllers\AllergyProfileController;
use App\Modules\Accounts\Http\Controllers\BusinessProfileController;
use App\Modules\Accounts\Http\Controllers\DataExportController;
use App\Modules\Accounts\Http\Controllers\DeleteAccountController;
use App\Modules\Accounts\Http\Controllers\NotificationController;
use App\Modules\Accounts\Http\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;

// Issue #4: accounts, roles and data rights. Every route needs a logged-in user;
// the policies (checked in the controllers and form requests) decide the rest.
Route::middleware('auth')->group(function () {
    // Saving the food business details form.
    Route::put('/profile/business', [BusinessProfileController::class, 'update'])->name('business-profile.update');

    // The "My data" page, and the link that downloads their data as a file.
    Route::get('/my-data', [DataExportController::class, 'show'])->name('account.export');
    Route::get('/my-data/download', [DataExportController::class, 'download'])->name('account.export.download');

    // Same URL and name as Breeze's delete route, so the existing form keeps working.
    Route::delete('/profile', DeleteAccountController::class)->name('profile.destroy');

    // Issue #5: the allergy profile page, saving it, and withdrawing consent.
    // There's no user number in these addresses, so each person can only
    // ever reach their own allergy profile.
    Route::get('/allergy-profile', [AllergyProfileController::class, 'show'])->name('allergy-profile.show');
    Route::put('/allergy-profile', [AllergyProfileController::class, 'update'])->name('allergy-profile.update');
    Route::delete('/allergy-profile', [AllergyProfileController::class, 'destroy'])->name('allergy-profile.destroy');

    // Issue #10: the Notifications page, opening one, and marking one or all as read.
    // NotificationPolicy checks each one belongs to the logged-in person.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{id}/open', [NotificationController::class, 'open'])->whereUuid('id')->name('notifications.open');
    Route::patch('/notifications/{id}/read', [NotificationController::class, 'read'])->whereUuid('id')->name('notifications.read');

    // The admin's "Manage users" page, and changing someone's role from it.
    Route::get('/admin/users', [UserRoleController::class, 'index'])->name('admin.users.index');
    Route::patch('/admin/users/{user}/role', [UserRoleController::class, 'update'])->name('admin.users.role');
});
