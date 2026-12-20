<?php

namespace App\Modules\Listings\Http\Requests;

// Issue #6: this file checks the edit form.
// The rules are the same as for a new listing (so they're copied from StoreListingRequest);
// only the permission check is different.
class UpdateListingRequest extends StoreListingRequest
{
    // Is this person allowed to edit this listing? I ask ListingPolicy::update.
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('listing'));
    }
}
