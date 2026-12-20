<?php

namespace App\Modules\Reservations\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

// Experiment only (issue #3): checks the user id sent by the load test.
class ClaimExperimentRequest extends FormRequest
{
    public function authorize(): bool
    {
        // The route only exists in the local environment, so no login is needed.
        return true;
    }

    // The rules the request has to follow.
    public function rules(): array
    {
        return [
            // A user number is needed, and it must be a whole number of 1 or more.
            'user_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
