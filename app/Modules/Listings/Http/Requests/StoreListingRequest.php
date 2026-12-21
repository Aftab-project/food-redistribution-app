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
use Illuminate\Validation\Validator;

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

            // Issue #21: photos are optional. Up to 3, each a JPEG, PNG or WebP image of
            // 5 MB (5120 KB) or less. The size limit in pixels stops huge images using up
            // all the memory when they're re-saved.
            'photos' => ['nullable', 'array', 'max:'.Listing::MAX_PHOTOS],
            // "nullable" because the form has a box for each photo, and empty boxes are sent as nothing.
            'photos.*' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],

            // An optional short description for each new photo (photo_alts[0] goes with photos[0]),
            // and for photos already saved, keyed by the photo's id (edit page only).
            'photo_alts' => ['nullable', 'array'],
            'photo_alts.*' => ['nullable', 'string', 'max:150'],
            'saved_photo_alts' => ['nullable', 'array'],
            'saved_photo_alts.*' => ['nullable', 'string', 'max:150'],

            // Individuals must tick the box saying it's sealed packaged food or whole raw produce.
            // Food businesses don't see this box.
            'sealed_declaration' => [
                Rule::when($this->user()->role === Role::Individual, ['accepted']),
            ],
        ];
    }

    // Issue #21: one more check after the rules above. The photos already on the listing,
    // minus any being removed, plus the new ones, can't be more than 3.
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $total = $this->existingPhotoCount()
                    - count(array_unique((array) $this->input('remove_photos', [])))
                    + count(array_filter($this->file('photos', [])));

                if ($total > Listing::MAX_PHOTOS) {
                    $validator->errors()->add('photos', 'A listing can have up to 3 photos. Remove one before adding another.');
                }
            },
        ];
    }

    // How many photos the listing has already. A new listing has none.
    // UpdateListingRequest changes this to count the listing's saved photos.
    protected function existingPhotoCount(): int
    {
        return 0;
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
            'photos.max' => 'A listing can have up to 3 photos.',
            'photos.*.uploaded' => 'A photo couldn\'t be uploaded. It may be too big.',
            'photos.*.image' => 'Each photo must be a JPEG, PNG or WebP image.',
            'photos.*.mimes' => 'Each photo must be a JPEG, PNG or WebP image.',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.dimensions' => 'Each photo must be 5000 pixels or less on each side.',
            'photo_alts.*.max' => 'Each photo description must be 150 characters or fewer.',
            'saved_photo_alts.*.max' => 'Each photo description must be 150 characters or fewer.',
        ];
    }
}
