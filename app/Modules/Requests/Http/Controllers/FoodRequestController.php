<?php

namespace App\Modules\Requests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Requests\Actions\FindRequestsNear;
use App\Modules\Requests\Actions\PostFoodRequest;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Http\Requests\BoardRequest;
use App\Modules\Requests\Http\Requests\StoreFoodRequestRequest;
use App\Modules\Requests\Models\FoodRequest;
use App\Support\DietaryTag;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupFailed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

// Issue #11: the Requests board pages. The checks happen in FoodRequestPolicy and the
// form requests; the saving and searching happen in the actions.
class FoodRequestController extends Controller
{
    // The board: their own requests, and open requests near the postcode they typed.
    public function index(BoardRequest $request, FindRequestsNear $find, PostcodeLookup $postcodes): View
    {
        $nearby = null;

        // Only search once they've typed a postcode.
        if ($request->filled('postcode')) {
            try {
                $place = $postcodes->find($request->validated('postcode'));
            } catch (PostcodeLookupFailed $e) {
                throw ValidationException::withMessages(['postcode' => $e->getMessage()]);
            }

            $nearby = $find->handle($request->user(), $place['latitude'], $place['longitude'], $request->radius());
        }

        return view('requests::index', [
            'nearby' => $nearby,
            // All their own requests, newest first, so they can close or delete them.
            'mine' => $request->user()->foodRequests()->latest()->latest('id')->get(),
            'radius' => $request->radius(),
            'radiusOptions' => FoodRequest::RADIUS_OPTIONS,
        ]);
    }

    // The empty "Ask for food" form.
    public function create(): View
    {
        Gate::authorize('create', FoodRequest::class);

        return view('requests::create', [
            'dietaryTags' => DietaryTag::cases(),
            'radiusOptions' => FoodRequest::RADIUS_OPTIONS,
            'maxEndDate' => today()->addDays(FoodRequest::MAX_DAYS)->toDateString(),
        ]);
    }

    // Saving a new request. StoreFoodRequestRequest has already checked the form and the permission.
    public function store(StoreFoodRequestRequest $request, PostFoodRequest $action): RedirectResponse
    {
        $action->handle($request->user(), $request->validated());

        return redirect()->route('requests.index')->with('status', 'request-posted');
    }

    // Closing a request, so it leaves the board and gets no more matches. Only the person who asked.
    public function close(FoodRequest $foodRequest): RedirectResponse
    {
        Gate::authorize('close', $foodRequest);

        $foodRequest->status = FoodRequestStatus::Closed;
        $foodRequest->save();

        return redirect()->route('requests.index')->with('status', 'request-closed');
    }

    // Deleting a request for good. Only the person who asked.
    public function destroy(FoodRequest $foodRequest): RedirectResponse
    {
        Gate::authorize('delete', $foodRequest);

        $foodRequest->delete();

        return redirect()->route('requests.index')->with('status', 'request-deleted');
    }
}
