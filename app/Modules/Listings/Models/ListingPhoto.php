<?php

namespace App\Modules\Listings\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Issue #21: one photo of a listing. The file is kept privately on the "local" disk,
// and is only sent to people ListingPolicy::view allows (see ListingPhotoController).
#[Fillable(['path'])]
class ListingPhoto extends Model
{
    // Each photo belongs to one listing.
    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
