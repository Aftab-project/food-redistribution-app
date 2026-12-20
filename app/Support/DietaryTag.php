<?php

namespace App\Support;

// Issue #6: the dietary tags a donor can add to a listing.
// It lives in the shared Support folder because search (#7) will filter by the same tags.
enum DietaryTag: string
{
    // Each line is one tag. The word on the right is what gets saved in the database.
    case Halal = 'halal';
    case Kosher = 'kosher';
    case Vegetarian = 'vegetarian';
    case Vegan = 'vegan';

    // The name to show on the screen, e.g. "halal" becomes "Halal".
    public function label(): string
    {
        return match ($this) {
            self::Halal => 'Halal',
            self::Kosher => 'Kosher',
            self::Vegetarian => 'Vegetarian',
            self::Vegan => 'Vegan',
        };
    }

    // Gives back just the saved words, e.g. ['halal', 'kosher', ...].
    // I use this to check a form only sends real tags.
    public static function values(): array
    {
        return array_map(fn (self $tag) => $tag->value, self::cases());
    }
}
