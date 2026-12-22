<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use App\Modules\Moderation\Actions\SubmitReport;
use App\Modules\Moderation\Enums\ReportReason;
use App\Modules\Moderation\Http\Requests\ReportItemRequest;
use App\Modules\Moderation\Models\Report;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #12: the report form for a listing, a listing photo or a request, and saving it.
// The checks happen in ReportPolicy and ReportItemRequest; the saving in SubmitReport.
class ReportController extends Controller
{
    // The report form for a listing.
    public function listing(Listing $listing): View
    {
        return $this->form($listing, route('reports.listing.store', $listing), route('listings.show', $listing));
    }

    // The report form for one photo of a listing.
    public function photo(Listing $listing, ListingPhoto $photo): View
    {
        return $this->form($photo, route('reports.photo.store', [$listing, $photo]), route('listings.show', $listing));
    }

    // The report form for a request on the board.
    public function foodRequest(FoodRequest $foodRequest): View
    {
        return $this->form($foodRequest, route('reports.request.store', $foodRequest), route('requests.index'));
    }

    // Saving a report about a listing. ReportItemRequest has already checked the form and the permission.
    // (Each kind of item has its own method, so Laravel loads the right item from the address.)
    public function storeListing(ReportItemRequest $request, Listing $listing, SubmitReport $action): RedirectResponse
    {
        $action->handle($request->user(), $listing, $request->validated());

        return redirect()->route('listings.show', $listing)->with('status', 'report-sent');
    }

    // Saving a report about a photo, then back to its listing.
    public function storePhoto(ReportItemRequest $request, Listing $listing, ListingPhoto $photo, SubmitReport $action): RedirectResponse
    {
        $action->handle($request->user(), $photo, $request->validated());

        return redirect()->route('listings.show', $listing)->with('status', 'report-sent');
    }

    // Saving a report about a request, then back to the board.
    public function storeRequest(ReportItemRequest $request, FoodRequest $foodRequest, SubmitReport $action): RedirectResponse
    {
        $action->handle($request->user(), $foodRequest, $request->validated());

        return redirect()->route('requests.index')->with('status', 'report-sent');
    }

    // The same form page for every kind of item.
    private function form(Model $item, string $action, string $back): View
    {
        Gate::authorize('create', [Report::class, $item]);

        return view('moderation::report', [
            'type' => Report::typeLabel($item->getMorphClass()),
            'description' => Report::describe($item),
            'action' => $action,
            'back' => $back,
            'reasons' => ReportReason::cases(),
        ]);
    }
}
