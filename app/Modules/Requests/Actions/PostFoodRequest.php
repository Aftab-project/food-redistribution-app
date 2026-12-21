<?php

namespace App\Modules\Requests\Actions;

use App\Models\User;
use App\Modules\Requests\Enums\FoodRequestStatus;
use App\Modules\Requests\Models\FoodRequest;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Issue #11: saves a new request on the board.
// It only runs after the form has been checked (in StoreFoodRequestRequest).
class PostFoodRequest
{
    // The same postcode lookup as listings, so saved postcodes are shared.
    public function __construct(private PostcodeLookup $postcodes) {}

    // $user is the person asking, $data is the checked form.
    public function handle(User $user, array $data): FoodRequest
    {
        // Turn the postcode into coordinates. If that fails, show the message under the postcode box.
        try {
            $place = $this->postcodes->find($data['postcode']);
        } catch (PostcodeLookupFailed $e) {
            throw ValidationException::withMessages(['postcode' => $e->getMessage()]);
        }

        $request = new FoodRequest([
            'title' => $data['title'],
            'dietary_tags' => array_values(array_unique($data['dietary_tags'] ?? [])),
            // The tidy postcode from postcodes.io, e.g. "SW1A 1AA".
            'postcode' => $place['postcode'],
            'radius_km' => $data['radius_km'],
            'ends_on' => $data['ends_on'],
        ]);
        $request->user_id = $user->id;
        $request->status = FoodRequestStatus::Open;

        // Save the location as a PostGIS point, longitude first. %F makes sure only a number goes in.
        $request->location = DB::raw(sprintf(
            'ST_SetSRID(ST_MakePoint(%F, %F), 4326)',
            $place['longitude'],
            $place['latitude'],
        ));

        $request->save();

        return $request->refresh();
    }
}
