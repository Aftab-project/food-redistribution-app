<?php

namespace App\Modules\Reservations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Actions\ChangeReservationStatus;
use App\Modules\Reservations\Actions\ClaimPortions;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Http\Requests\StoreReservationRequest;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #8: this file handles reserving food, the "My reservations" page,
// and the donor's confirm / collected buttons and either side's cancel button.
// The checks happen in ReservationPolicy; the work happens in the actions.
class ReservationController extends Controller
{
    // The "My reservations" page. It only shows the logged-in person's own reservations.
    public function index(Request $request): View
    {
        return view('reservations::index', [
            // Newest first, with each listing loaded.
            'reservations' => $request->user()->reservations()->with('listing')->latest()->get(),
        ]);
    }

    // Reserving portions. StoreReservationRequest has already checked the form and the permission.
    public function store(StoreReservationRequest $request, Listing $listing, ClaimPortions $claim): RedirectResponse
    {
        $claim->handle($listing, $request->user(), (int) $request->validated('portions'));

        return redirect()->route('reservations.index')->with('status', 'reservation-made');
    }

    // The donor confirms a Pending reservation. The recipient can then see the address.
    public function confirm(Reservation $reservation, ChangeReservationStatus $change): RedirectResponse
    {
        Gate::authorize('confirm', $reservation);

        $change->handle($reservation, ReservationStatus::Confirmed);

        return back()->with('status', 'reservation-confirmed');
    }

    // The donor marks a Confirmed reservation as collected.
    public function collect(Reservation $reservation, ChangeReservationStatus $change): RedirectResponse
    {
        Gate::authorize('collect', $reservation);

        $change->handle($reservation, ReservationStatus::Collected);

        return back()->with('status', 'reservation-collected');
    }

    // Either side cancels before collection. The portions go back on the listing.
    public function cancel(Request $request, Reservation $reservation, ChangeReservationStatus $change): RedirectResponse
    {
        Gate::authorize('cancel', $reservation);

        // Issue #10: pass who cancelled, so the other person gets the notification.
        $change->handle($reservation, ReservationStatus::Cancelled, $request->user());

        return back()->with('status', 'reservation-cancelled');
    }
}
