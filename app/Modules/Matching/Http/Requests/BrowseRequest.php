<?php

namespace App\Modules\Matching\Http\Requests;

use App\Modules\Matching\Enums\SortOrder;
use App\Support\Allergen;
use App\Support\DietaryTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Checks the filters and the sort order on the "Find food" page when browsing without a postcode.
// SearchRequest builds on this and adds the postcode, location and distance.
class BrowseRequest extends FormRequest
{
    // Anyone logged in can browse (the route already needs a login).
    public function authorize(): bool
    {
        return true;
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            // Allergens to avoid. Each one must be one of the 14 UK groups.
            'allergens' => ['nullable', 'array'],
            'allergens.*' => ['string', Rule::in(Allergen::values())],

            // Diets. Each one must be halal, kosher, vegetarian or vegan.
            'diets' => ['nullable', 'array'],
            'diets.*' => ['string', Rule::in(DietaryTag::values())],

            // The sort order. SortOrder::pick swaps one that doesn't fit the page for the default.
            'sort' => ['nullable', Rule::enum(SortOrder::class)],
        ];
    }

    // Every allergen to avoid: the ones ticked on the page plus the ones in their
    // allergy profile (only if they agreed to it, see User::consentedAllergens).
    public function allergensToAvoid(): array
    {
        return array_values(array_unique(array_merge($this->validated('allergens') ?? [], $this->user()->consentedAllergens())));
    }
}
