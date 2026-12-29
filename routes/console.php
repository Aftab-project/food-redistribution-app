<?php

use App\Modules\Listings\Jobs\EndFinishedListings;
use App\Modules\Listings\Jobs\ExpireUseByListings;
use App\Modules\Requests\Jobs\CloseExpiredRequests;
use App\Modules\Reservations\Jobs\ExpireUnconfirmedReservations;
use App\Modules\Reservations\Jobs\MarkNoShows;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// An example terminal command that came with Laravel. It prints a quote.
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Issue #9: the scheduler puts these jobs on the database queue every five minutes.
// withoutOverlapping() stops a second copy starting while one is still running.
Schedule::job(new ExpireUseByListings)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new ExpireUnconfirmedReservations)->everyFiveMinutes()->withoutOverlapping();
Schedule::job(new MarkNoShows)->everyFiveMinutes()->withoutOverlapping();

// Issue #11: close requests on the board once their end date has passed.
Schedule::job(new CloseExpiredRequests)->everyFiveMinutes()->withoutOverlapping();

// Mark listings as Ended once their pickup window has ended, and expire their Pending reservations.
Schedule::job(new EndFinishedListings)->everyFiveMinutes()->withoutOverlapping();
