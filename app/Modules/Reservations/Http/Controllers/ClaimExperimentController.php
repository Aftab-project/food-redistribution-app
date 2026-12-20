<?php

namespace App\Modules\Reservations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reservations\Http\Requests\ClaimExperimentRequest;
use App\Modules\Reservations\Services\ClaimService;
use Illuminate\Http\JsonResponse;

// Experiment only (issue #3): the endpoint the k6 load test calls.
class ClaimExperimentController extends Controller
{
    // This runs each time k6 sends a claim.
    public function __invoke(ClaimExperimentRequest $request, int $listing, ClaimService $claims): JsonResponse
    {
        // Try to claim one portion for the user number k6 sent.
        $result = $claims->claim($listing, $request->integer('user_id'));

        // If it worked, send back the reservation number with code 201 ("created").
        if ($result->succeeded) {
            return response()->json(['reservation_id' => $result->reservationId], 201);
        }

        // If it didn't, send back the reason with code 409 ("conflict"), e.g. none left.
        return response()->json(['reason' => $result->reason], 409);
    }
}
