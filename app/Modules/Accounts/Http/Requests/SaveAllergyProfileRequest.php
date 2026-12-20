<?php

namespace App\Modules\Accounts\Http\Requests;

use App\Support\Allergen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// This file checks the allergy profile form before anything is saved.
// If the consent box isn't ticked, nothing is saved at all.
class SaveAllergyProfileRequest extends FormRequest
{
    // Is this person allowed to save this allergy profile?
    // I ask the permission rules (UserPolicy). You can only save your own.
    public function authorize(): bool
    {
        return $this->user()->can('manageAllergyProfile', $this->user());
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            // They must tick at least one allergen.
            // (If they don't want to save any, they withdraw consent instead.)
            'allergens' => ['required', 'array', 'min:1'],

            // Each ticked box must be one of the 14 real UK allergen groups.
            'allergens.*' => ['string', Rule::in(Allergen::values())],

            // The consent box must be ticked, or nothing is saved.
            'consent' => ['accepted'],
        ];
    }

    // My own wording for the error messages, so they're clear.
    public function messages(): array
    {
        return [
            'allergens.required' => 'Tick at least one allergen.',
            'allergens.min' => 'Tick at least one allergen.',
            'consent.accepted' => 'You need to tick the consent box before we can save your allergy information.',
        ];
    }
}
