<?php

namespace App\Modules\Requests\Http\Requests;

use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Issue #11: this file checks the postcode box on the Requests board.
// Both are optional: without a postcode the board only shows their own requests.
class BoardRequest extends FormRequest
{
    // Anyone logged in can look at the board (the route already needs a login).
    public function authorize(): bool
    {
        return true;
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            'postcode' => ['nullable', 'string', 'max:10'],
            'radius' => ['nullable', 'integer', Rule::in(FoodRequest::RADIUS_OPTIONS)],
        ];
    }

    // The radius to use: the one they chose, or 2 km.
    public function radius(): int
    {
        return (int) ($this->validated('radius') ?? 2);
    }
}
