<?php

use App\Modules\Moderation\Http\Controllers\AuditLogController;
use App\Modules\Moderation\Http\Controllers\BlockController;
use App\Modules\Moderation\Http\Controllers\ModerationQueueController;
use App\Modules\Moderation\Http\Controllers\ReportController;
use App\Modules\Moderation\Http\Controllers\SuspensionController;
use Illuminate\Support\Facades\Route;

// Issue #12: reports, blocks, the moderation queue and the audit log. Every route needs
// a logged-in user; the policies (checked in the controllers and form request) decide the rest.
Route::middleware('auth')->group(function () {
    // The report forms for a listing, a listing photo and a request.
    // scopeBindings() means the photo must belong to the listing, otherwise it's "not found".
    Route::get('/listings/{listing}/report', [ReportController::class, 'listing'])->name('reports.listing');
    Route::get('/listings/{listing}/photos/{photo}/report', [ReportController::class, 'photo'])->scopeBindings()->name('reports.photo');
    Route::get('/requests/{foodRequest}/report', [ReportController::class, 'foodRequest'])->name('reports.request');

    // Sending a report. throttle:10,1440 means each person can send at most 10 reports a day
    // (1440 minutes). "reports" gives this limit its own counter.
    Route::middleware('throttle:10,1440,reports')->group(function () {
        Route::post('/listings/{listing}/report', [ReportController::class, 'storeListing'])->name('reports.listing.store');
        Route::post('/listings/{listing}/photos/{photo}/report', [ReportController::class, 'storePhoto'])->scopeBindings()->name('reports.photo.store');
        Route::post('/requests/{foodRequest}/report', [ReportController::class, 'storeRequest'])->name('reports.request.store');
    });

    // Blocking the person behind a listing, a request or a reservation on their food.
    Route::post('/listings/{listing}/block', [BlockController::class, 'listing'])->name('blocks.listing');
    Route::post('/requests/{foodRequest}/block', [BlockController::class, 'foodRequest'])->name('blocks.request');
    Route::post('/reservations/{reservation}/block', [BlockController::class, 'reservation'])->name('blocks.reservation');

    // The "Blocked people" page, and unblocking.
    Route::get('/blocked-people', [BlockController::class, 'index'])->name('blocks.index');
    Route::delete('/blocked-people/{block}', [BlockController::class, 'destroy'])->name('blocks.destroy');

    // The moderation queue and its buttons (moderators and admins only).
    Route::get('/moderation', [ModerationQueueController::class, 'index'])->name('moderation.queue');
    Route::patch('/moderation/reports/{report}/dismiss', [ModerationQueueController::class, 'dismiss'])->name('moderation.dismiss');
    Route::patch('/moderation/reports/{report}/remove', [ModerationQueueController::class, 'remove'])->name('moderation.remove');
    Route::patch('/moderation/reports/{report}/suspend', [ModerationQueueController::class, 'suspend'])->name('moderation.suspend');

    // Lifting someone's suspension, from the "Manage users" page (admins only).
    Route::delete('/admin/users/{user}/suspension', [SuspensionController::class, 'destroy'])->name('admin.users.lift-suspension');

    // The audit log (admins only).
    Route::get('/admin/audit-log', [AuditLogController::class, 'index'])->name('admin.audit-log');
});
