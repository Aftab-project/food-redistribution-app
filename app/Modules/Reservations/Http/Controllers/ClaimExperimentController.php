<?php

namespace App\Modules\Reservations\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reservations\Http\Requests\ClaimExperimentRequest;
use App\Modules\Reservations\Services\ClaimService;
use Illuminate\Http\JsonResponse;

// Experiment only (issue #3): the endpoint the k6 load test calls.
class ClaimExperimentController extends Controller
{
    public function __invoke(ClaimExperimentRequest $request, int $listing, ClaimService $claims): JsonResponse
    {
        $result = $claims->claim($listing, $request->integer('user_id'));

        if ($result->succeeded) {
            return response()->json(['reservation_id' => $result->reservationId], 201);
        }

        return response()->json(['reason' => $result->reason], 409);
    }
}
