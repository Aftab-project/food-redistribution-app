<?php

namespace App\Modules\Matching\Http\Requests;

use Illuminate\Validation\Rule;

// Issue #7: this file checks the search form before anything is searched.
// The filters, the sort order and allergensToAvoid come from BrowseRequest.
class SearchRequest extends BrowseRequest
{
    // The rules each part of the form has to follow: the browse rules plus these.
    public function rules(): array
    {
        return parent::rules() + [
            // A postcode, unless they used their browser location instead.
            'postcode' => ['nullable', 'required_without:latitude', 'string', 'max:10'],

            // The browser location. Both numbers must come together and be real coordinates.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],

            // The radius must be one of the choices in config/matching.php (1, 2, 5 or 10 km).
            'radius' => ['required', 'integer', Rule::in(config('matching.radius_options'))],
        ];
    }

    // My own wording for the error messages, so they're clear.
    public function messages(): array
    {
        return [
            'postcode.required_without' => 'Enter a postcode, or use your location.',
            'radius.required' => 'Choose how far you can travel.',
            'radius.in' => 'Choose 1, 2, 5 or 10 km.',
        ];
    }
}
