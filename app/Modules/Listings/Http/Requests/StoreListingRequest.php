<?php

namespace App\Modules\Listings\Http\Requests;

use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Models\Listing;
use App\Support\Allergen;
use App\Support\DietaryTag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Issue #6: this file checks the "List food" form before anything is saved.
class StoreListingRequest extends FormRequest
{
    // Is this person allowed to post a listing? I ask ListingPolicy::create.
    public function authorize(): bool
    {
        return $this->user()->can('create', Listing::class);
    }

    // The rules each part of the form has to follow.
    public function rules(): array
    {
        return [
            // A short title and a description.
            'title' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:2000'],

            // At least one portion.
            'portions' => ['required', 'integer', 'min:1', 'max:1000'],

            // Use-by or best-before.
            'date_type' => ['required', Rule::enum(DateType::class)],

            // The date on the food. A use-by date can't be in the past (today is fine).
            // A best-before date can be in the past: the listing then shows a notice.
            'food_date' => [
                'required',
                'date',
                Rule::when($this->input('date_type') === DateType::UseBy->value, ['after_or_equal:today']),
            ],

            // One of the three allergen options must be picked.
            'allergen_status' => ['required', Rule::enum(AllergenStatus::class)],

            // If they picked "it contains some", they must tick at least one allergen.
            // If they picked "none" or "unknown", they can't tick any (that would contradict it).
            'allergens' => [
                Rule::requiredIf($this->input('allergen_status') === AllergenStatus::Contains->value),
                'prohibited_unless:allergen_status,'.AllergenStatus::Contains->value,
                'array',
                'min:1',
            ],
            // Each ticked allergen must be one of the 14 UK groups.
            'allergens.*' => ['string', Rule::in(Allergen::values())],

            // Dietary tags are optional, but each one must be a real tag.
            'dietary_tags' => ['nullable', 'array'],
            'dietary_tags.*' => ['string', Rule::in(DietaryTag::values())],

            // The pickup window. The end must be after the start.
            'pickup_starts_at' => ['required', 'date'],
            'pickup_ends_at' => ['required', 'date', 'after:pickup_starts_at'],

            // The postcode is checked with postcodes.io when saving (in SaveListing).
            'postcode' => ['required', 'string', 'max:10'],

            // The exact address. Only the donor sees it for now.
            'pickup_address' => ['required', 'string', 'max:255'],

            // Individuals must tick the box saying it's sealed packaged food or whole raw produce.
            // Food businesses don't see this box.
            'sealed_declaration' => [
                Rule::when($this->user()->role === Role::Individual, ['accepted']),
            ],
        ];
    }

    // My own wording for the error messages, so they're clear.
    public function messages(): array
    {
        return [
            'portions.min' => 'There must be at least one portion.',
            'food_date.after_or_equal' => 'The use-by date can\'t be in the past. Food past its use-by date can\'t be listed.',
            'allergen_status.required' => 'Choose one of the allergen options.',
            'allergens.required' => 'Tick which allergens the food contains.',
            'allergens.min' => 'Tick which allergens the food contains.',
            'allergens.prohibited_unless' => 'Only tick allergens if you chose "It contains some of the 14 allergens".',
            'pickup_ends_at.after' => 'The pickup end time must be after the start time.',
            'sealed_declaration.accepted' => 'You need to confirm the food is sealed packaged food or whole raw produce.',
        ];
    }
}
