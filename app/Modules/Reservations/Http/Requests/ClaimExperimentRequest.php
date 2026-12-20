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

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
