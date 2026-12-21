<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Actions\SaveListing;
use App\Modules\Listings\Actions\SaveListingPhotos;
use App\Modules\Listings\Actions\WithdrawListing;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Http\Requests\StoreListingRequest;
use App\Modules\Listings\Http\Requests\UpdateListingRequest;
use App\Modules\Listings\Models\Listing;
use App\Modules\Requests\Actions\NotifyMatchingRequesters;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;
use App\Support\Allergen;
use App\Support\DietaryTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #6: this file handles the listing pages: "My listings", the form to
// add or edit a listing, the listing's own page, and withdrawing it.
// The checks happen in ListingPolicy and the form requests; the saving happens in the actions.
class ListingController extends Controller
{
    // The "My listings" page. It only ever shows the logged-in person's own listings.
    public function mine(Request $request): View
    {
        return view('listings::mine', [
            // Newest first.
            // Issue #21: with('photos') loads all their photos in one go, for the cards.
            'listings' => $request->user()->listings()->with('photos')->latest()->get(),
            // Issue #8: Pending and Confirmed reservations on their listings, oldest first.
            'requests' => Reservation::query()
                ->whereHas('listing', fn ($query) => $query->where('user_id', $request->user()->id))
                ->whereIn('status', [ReservationStatus::Pending->value, ReservationStatus::Confirmed->value])
                ->with(['listing', 'recipient'])
                ->oldest()
                ->get(),
        ]);
    }

    // The empty "List food" form.
    public function create(): View
    {
        // Check they're allowed to post first.
        Gate::authorize('create', Listing::class);

        return view('listings::create', $this->formOptions());
    }

    // Saving a new listing. StoreListingRequest has already checked the form and the permission.
    public function store(StoreListingRequest $request, SaveListing $action, SaveListingPhotos $photos, NotifyMatchingRequesters $matches): RedirectResponse
    {
        // Issue #21: save the listing and its photos together. If the photos fail,
        // the listing isn't saved either.
        $listing = DB::transaction(function () use ($request, $action, $photos) {
            $listing = $action->handle($request->user(), $request->validated());
            $photos->handle($listing, $request->file('photos', []), [], $request->input('photo_alts', []));

            return $listing;
        });

        // Issue #11: tell anyone whose request on the board this new listing matches.
        // This is after the transaction, so it only happens once the listing is really saved.
        $matches->handle($listing);

        // Go to the new listing's page with a "Listing saved." message.
        return redirect()->route('listings.show', $listing)->with('status', 'listing-saved');
    }

    // A listing's own page. Anyone logged in can see it, if ListingPolicy::view says yes.
    public function show(Listing $listing): View
    {
        Gate::authorize('view', $listing);

        return view('listings::show', ['listing' => $listing]);
    }

    // The edit form, filled in with the listing's details. Only the donor can open it.
    public function edit(Listing $listing): View
    {
        Gate::authorize('update', $listing);

        return view('listings::edit', ['listing' => $listing] + $this->formOptions());
    }

    // Saving changes. UpdateListingRequest has already checked the form and that they're the donor.
    public function update(UpdateListingRequest $request, Listing $listing, SaveListing $action, SaveListingPhotos $photos): RedirectResponse
    {
        // Issue #21: save the changes, add any new photos and remove the ticked ones, all together.
        DB::transaction(function () use ($request, $listing, $action, $photos) {
            $action->handle($request->user(), $request->validated(), $listing);
            $photos->handle(
                $listing,
                $request->file('photos', []),
                $request->input('remove_photos', []),
                $request->input('photo_alts', []),
                $request->input('saved_photo_alts', []),
            );
        });

        return redirect()->route('listings.show', $listing)->with('status', 'listing-saved');
    }

    // Taking a listing down. Only the donor can do this.
    public function withdraw(Listing $listing, WithdrawListing $action): RedirectResponse
    {
        Gate::authorize('withdraw', $listing);

        $action->handle($listing);

        return redirect()->route('listings.mine')->with('status', 'listing-withdrawn');
    }

    // The choices the form needs: the 14 allergens, the dietary tags and so on.
    private function formOptions(): array
    {
        return [
            'allergens' => Allergen::cases(),
            'dietaryTags' => DietaryTag::cases(),
            'dateTypes' => DateType::cases(),
            'allergenStatuses' => AllergenStatus::cases(),
        ];
    }
}
