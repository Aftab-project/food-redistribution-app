<?php

namespace App\Modules\Listings\Http\Requests;

use Illuminate\Validation\Rule;

// Issue #6: this file checks the edit form.
// The rules come from StoreListingRequest, plus (issue #21) choosing photos to remove.
// The permission check is different: only the donor can edit.
class UpdateListingRequest extends StoreListingRequest
{
    // Is this person allowed to edit this listing? I ask ListingPolicy::update.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('listing'));
    }

    // The same rules as a new listing, plus (issue #21) the photos ticked to be removed.
    // Each one must be a photo of this listing, so nobody can remove someone else's photo.
    public function rules(): array
    {
        return parent::rules() + [
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => [
                'integer',
                Rule::exists('listing_photos', 'id')->where('listing_id', $this->route('listing')->id),
            ],
        ];
    }

    // Issue #21: the photos this listing already has, for the "up to 3" check.
    protected function existingPhotoCount(): int
    {
        return $this->route('listing')->photos()->count();
    }
}
