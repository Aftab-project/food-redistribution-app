<?php

namespace App\Modules\Requests\Models;

use App\Models\User;
use App\Modules\Requests\Enums\FoodRequestStatus;
use Database\Factories\FoodRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

// Issue #11: one request on the community board, e.g. "Rice" within 2 km of SW1A 1AA.
// user_id, location and status are left out of Fillable on purpose: only my code sets those.
#[Fillable(['title', 'dietary_tags', 'postcode', 'radius_km', 'ends_on'])]
// The raw map point is never included when a request is turned into JSON.
#[Hidden(['location'])]
class FoodRequest extends Model
{
    // HasFactory lets my tests make pretend requests quickly.
    use HasFactory;

    // The radius choices, the same as search (1, 2, 5 or 10 km).
    public const RADIUS_OPTIONS = [1, 2, 5, 10];

    // The most days ahead the end date can be.
    public const MAX_DAYS = 14;

    // Common words that say nothing about the food, so they're ignored when matching.
    // Words under 3 letters (like "a", "of" and "in") are ignored as well.
    private const COMMON_WORDS = [
        'and', 'the', 'for', 'any', 'some', 'with', 'from', 'into', 'our', 'your',
        'please', 'looking', 'need', 'needed', 'want', 'wanted',
    ];

    // Tell Laravel how to treat some of the saved values.
    protected function casts(): array
    {
        return [
            'dietary_tags' => 'array',
            'ends_on' => 'date',
            'status' => FoodRequestStatus::class,
        ];
    }

    // My factory is in database/factories, so I tell Laravel where to find it.
    protected static function newFactory(): FoodRequestFactory
    {
        return FoodRequestFactory::new();
    }

    // Each request belongs to the person who posted it.
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Did this person post this request? Yes or no.
    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === $user->id;
    }

    // Is it still open? Yes or no.
    public function isOpen(): bool
    {
        return $this->status === FoodRequestStatus::Open;
    }

    // The area to show others: only the first part of the postcode, e.g. "SW1A 1AA" becomes "SW1A".
    public function area(): string
    {
        return Str::before($this->postcode, ' ');
    }

    // The words that matter in some text, in lower case, with short and common words taken out.
    // e.g. "Looking for some Basmati rice!" gives ['basmati', 'rice'].
    public static function keywords(string $text): array
    {
        // Split on anything that isn't a letter or a number.
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY);

        // Keep words of 3 letters or more that aren't in the common list, each only once.
        $kept = array_filter($words, fn ($word) => mb_strlen($word) >= 3 && ! in_array($word, self::COMMON_WORDS, true));

        return array_values(array_unique($kept));
    }
}
