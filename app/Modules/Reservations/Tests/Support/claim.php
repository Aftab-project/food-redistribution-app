<?php

// Issue #8, tests only: makes one real claim from the command line.
// ReservationConcurrencyTest starts many of these at once.
// Usage: php claim.php {listing id} {user id} {start time}

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Actions\ClaimPortions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Validation\ValidationException;

// Start the app, the same way "php artisan" does.
require __DIR__.'/../../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Read the listing, the user and the shared start time.
[, $listingId, $userId, $startAt] = $argv;

// Wait until the shared start time, so all the claims overlap.
while (microtime(true) < (float) $startAt) {
    usleep(1000);
}

// Try to reserve one portion, and print whether it worked.
try {
    app(ClaimPortions::class)->handle(Listing::findOrFail($listingId), User::findOrFail($userId), 1);
    echo "Reserved\n";
} catch (ValidationException) {
    echo "Failed\n";
}
