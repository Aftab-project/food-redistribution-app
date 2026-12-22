<?php

namespace App\Modules\Moderation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Moderation\Actions\BlockUser;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Models\FoodRequest;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

// Issue #12: blocking someone from a listing, a request or a reservation, the
// "Blocked people" page, and unblocking. The checks happen in BlockPolicy.
class BlockController extends Controller
{
    // The "Blocked people" page. It only shows the logged-in person's own blocks.
    public function index(Request $request): View
    {
        return view('moderation::blocks', [
            'blocks' => Block::query()->where('blocker_id', $request->user()->id)->latest()->latest('id')->get(),
        ]);
    }

    // Block the donor of a listing.
    public function listing(Request $request, Listing $listing, BlockUser $action): RedirectResponse
    {
        Gate::authorize('create', [Block::class, $listing]);

        $action->handle($request->user(), $listing->donor, 'Listing: '.$listing->title);

        return redirect()->route('blocks.index')->with('status', 'blocked');
    }

    // Block the person who asked for a request.
    public function foodRequest(Request $request, FoodRequest $foodRequest, BlockUser $action): RedirectResponse
    {
        Gate::authorize('create', [Block::class, $foodRequest]);

        $action->handle($request->user(), $foodRequest->requester, 'Request: '.$foodRequest->title);

        return redirect()->route('blocks.index')->with('status', 'blocked');
    }

    // The donor blocks the person who reserved their food.
    public function reservation(Request $request, Reservation $reservation, BlockUser $action): RedirectResponse
    {
        Gate::authorize('create', [Block::class, $reservation]);

        $action->handle($request->user(), $reservation->recipient, 'Reservation on: '.$reservation->listing->title);

        return redirect()->route('blocks.index')->with('status', 'blocked');
    }

    // Unblock someone. Only the person who blocked them.
    public function destroy(Block $block): RedirectResponse
    {
        Gate::authorize('delete', $block);

        $block->delete();

        return redirect()->route('blocks.index')->with('status', 'unblocked');
    }
}
