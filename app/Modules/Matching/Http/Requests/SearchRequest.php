<?php

namespace App\Modules\Matching\Http\Requests;

use App\Support\Allergen;
use App\Support\DietaryTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Issue #7: this file checks the search form before anything is searched.
class SearchRequest extends FormRequest
{
    // Anyone logged in can search (the route already needs a login).
    public function authorize(): bool
    {
        return true;
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            // A postcode, unless they used their browser location instead.
            'postcode' => ['nullable', 'required_without:latitude', 'string', 'max:10'],

            // The browser location. Both numbers must come together and be real coordinates.
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],

            // The radius must be one of the choices in config/matching.php (1, 2, 5 or 10 km).
            'radius' => ['required', 'integer', Rule::in(config('matching.radius_options'))],

            // Allergens to avoid. Each one must be one of the 14 UK groups.
            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['string', Rule::in(Allergen::values())],

            // Diets. Each one must be halal, kosher, vegetarian or vegan.
            'diets' => ['nullable', 'array'],
            'diets.*' => ['string', Rule::in(DietaryTag::values())],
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

    // Every allergen to avoid: the ones ticked on the page plus the ones in their
    // allergy profile (only if they agreed to it, see User::consentedAllergens).
    public function allergensToAvoid(): array
    {
        return array_values(array_unique(array_merge($this->validated('allergens') ?? [], $this->user()->consentedAllergens())));
    }
}
