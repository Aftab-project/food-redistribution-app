<?php

namespace App\Modules\Requests\Actions;

use App\Models\User;
use App\Modules\Moderation\Models\Block;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

// Issue #11: the open requests near a point, for the Requests board, newest first.
// Their own requests are left out, because the board lists those separately.
class FindRequestsNear
{
    public function handle(User $viewer, float $latitude, float $longitude, int $radiusKm): LengthAwarePaginator
    {
        return FoodRequest::query()
            // Only what the board shows. The exact point is never selected.
            ->select(['id', 'user_id', 'title', 'dietary_tags', 'postcode', 'radius_km', 'ends_on', 'status', 'created_at'])
            ->where('status', FoodRequestStatus::Open->value)
            // The end day itself still counts as open, until the scheduler closes it.
            ->whereDate('ends_on', '>=', today())
            ->where('user_id', '!=', $viewer->id)
            // Issue #12: leave out people they've blocked, or who have blocked them.
            ->whereNotIn('user_id', Block::idsHiddenFrom($viewer))
            // Issue #12: and requests from suspended people, until the suspension is lifted.
            ->whereNotIn('user_id', User::suspendedIds())
            // Within the radius, in metres, using the GiST index.
            ->whereRaw(
                'ST_DWithin(location, ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography, ?)',
                [$longitude, $latitude, $radiusKm * 1000],
            )
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }
}
