<?php

namespace App\Modules\Reservations\Exceptions;

use App\Modules\Reservations\Enums\ReservationStatus;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

// Issue #8: thrown when something tries a change between states that isn't allowed,
// e.g. Collected to Cancelled, or two people changing the same reservation at once.
class InvalidStatusChange extends RuntimeException
{
    public function __construct(ReservationStatus $from, ReservationStatus $to)
    {
        parent::__construct("A reservation can't go from {$from->value} to {$to->value}.");
    }

    // If this happens during a web request, go back with a plain message instead of an error page.
    public function render(): RedirectResponse
    {
        return back()->withErrors(['reservation' => 'This reservation has already changed. Please check it again.']);
    }
}
