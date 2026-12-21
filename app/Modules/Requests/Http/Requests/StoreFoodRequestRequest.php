<?php

namespace App\Modules\Requests\Http\Requests;

use App\Modules\Requests\Models\FoodRequest;
use App\Support\DietaryTag;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Issue #11: this file checks the "Ask for food" form before anything is saved.
class StoreFoodRequestRequest extends FormRequest
{
    // FoodRequestPolicy::create decides if they can post.
    public function authorize(): bool
    {
        return $this->user()->can('create', FoodRequest::class);
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            // A short title. It needs at least one word that can be matched,
            // otherwise no listing could ever match it.
            'title' => ['required', 'string', 'max:80', function (string $attribute, mixed $value, Closure $fail) {
                if (is_string($value) && FoodRequest::keywords($value) === []) {
                    $fail('Say what food you\'re looking for, like "rice" or "baby food".');
                }
            }],

            // Diets. Each one must be halal, kosher, vegetarian or vegan.
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['string', Rule::in(DietaryTag::values())],

            // The postcode for the area. postcodes.io checks it's real in PostFoodRequest.
            'postcode' => ['required', 'string', 'max:10'],

            // 1, 2, 5 or 10 km.
            'radius_km' => ['required', 'integer', Rule::in(FoodRequest::RADIUS_OPTIONS)],

            // The end date: from today up to 14 days away.
            'ends_on' => [
                'required', 'date',
                'after_or_equal:today',
                'before_or_equal:'.today()->addDays(FoodRequest::MAX_DAYS)->toDateString(),
            ],
        ];
    }

    // My own wording for the error messages, so they're clear.
    public function messages(): array
    {
        return [
            'title.required' => 'Say what food you\'re looking for.',
            'postcode.required' => 'Enter a postcode for your area.',
            'radius_km.required' => 'Choose how far you can travel.',
            'radius_km.in' => 'Choose 1, 2, 5 or 10 km.',
            'ends_on.required' => 'Choose when your request ends.',
            'ends_on.after_or_equal' => 'The end date can\'t be in the past.',
            'ends_on.before_or_equal' => 'The end date can be at most 14 days away.',
        ];
    }
}
