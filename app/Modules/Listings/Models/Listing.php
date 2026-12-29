<?php

namespace App\Modules\Listings\Models;

use App\Models\User;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use Database\Factories\ListingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Issue #6: one food listing.
// The columns that can be filled in from the form. user_id, location, status and
// sealed_declared_at are left out on purpose: only my code sets those.
#[Fillable([
    'title', 'description', 'portions', 'date_type', 'food_date', 'allergen_status', 'allergens',
    'dietary_tags', 'pickup_starts_at', 'pickup_ends_at', 'postcode', 'pickup_address',
])]
// The private pickup address and the raw map point are never included when a listing
// is turned into JSON, so they can't leak out by accident.
#[Hidden(['pickup_address', 'location'])]
class Listing extends Model
{
    // HasFactory lets my tests make pretend listings quickly.
    use HasFactory;

    // Issue #21: the most photos a listing can have.
    public const MAX_PHOTOS = 3;

    // Tell Laravel how to treat some of the saved values.
    protected function casts(): array
    {
        return [
            // These are turned into the enums in the Enums folder.
            'date_type' => DateType::class,
            'allergen_status' => AllergenStatus::class,
            'status' => ListingStatus::class,
            // These are saved as lists in JSON.
            'allergens' => 'array',
            'dietary_tags' => 'array',
            // These are dates and times.
            'food_date' => 'date',
            'pickup_starts_at' => 'datetime',
            'pickup_ends_at' => 'datetime',
            'sealed_declared_at' => 'datetime',
        ];
    }

    // My factory is in database/factories, so I tell Laravel where to find it.
    protected static function newFactory(): ListingFactory
    {
        return ListingFactory::new();
    }

    // Each listing belongs to the person who posted it.
    public function donor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Issue #21: the listing's photos (up to 3), oldest first, so the first one added
    // is the one shown on listing cards. chaperone() gives each photo this listing
    // straight away, so ListingPhoto::altText() can use the title without another query.
    public function photos(): HasMany
    {
        return $this->hasMany(ListingPhoto::class)->oldest('id')->chaperone();
    }

    // Did this person post this listing? Yes or no.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    // Is the listing still up? Yes or no.
    public function isActive(): bool
    {
        return $this->status === ListingStatus::Active;
    }

    // Has the pickup window ended? If so, nobody can collect it, so it's hidden from others
    // straight away, even before EndFinishedListings marks it as Ended.
    public function hasPickupEnded(): bool
    {
        return $this->pickup_ends_at->lt(now());
    }

    // The pickup window as words, used everywhere pickup times are shown.
    // If it starts and ends on the same day, the date is only shown once:
    // "30 December 2026, 17:00 to 19:06". Otherwise both dates are shown:
    // "30 December 2026, 17:00 to 31 December 2026, 09:00".
    public function pickupWindowLabel(): string
    {
        $start = $this->pickup_starts_at->format('j F Y, H:i');
        $end = $this->pickup_starts_at->isSameDay($this->pickup_ends_at)
            ? $this->pickup_ends_at->format('H:i')
            : $this->pickup_ends_at->format('j F Y, H:i');

        return $start.' '.__('to').' '.$end;
    }

    // Is this food past its use-by date? If so, it must never be shown to others.
    // The use-by day itself still counts as OK.
    public function isPastUseBy(): bool
    {
        return $this->date_type === DateType::UseBy && $this->food_date->lt(today());
    }

    // Is this food past its best-before date? It can still be listed, but with a notice.
    public function isPastBestBefore(): bool
    {
        return $this->date_type === DateType::BestBefore && $this->food_date->lt(today());
    }

    // Did the donor say they don't know the allergens? If so, I show a warning.
    public function hasUnknownAllergens(): bool
    {
        return $this->allergen_status === AllergenStatus::Unknown;
    }
}
