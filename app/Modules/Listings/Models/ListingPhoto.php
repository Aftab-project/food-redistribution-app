<?php

namespace App\Modules\Listings\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Issue #21: one photo of a listing. The file is kept privately on the "local" disk,
// and is only sent to people ListingPolicy::view allows (see ListingPhotoController).
#[Fillable(['path', 'alt_text'])]
class ListingPhoto extends Model
{
    // Each photo belongs to one listing.
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    // The words screen readers say for this photo: the donor's description,
    // or the listing's title if they didn't write one.
    public function altText(): string
    {
        return $this->alt_text ?: $this->listing->title;
    }
}
