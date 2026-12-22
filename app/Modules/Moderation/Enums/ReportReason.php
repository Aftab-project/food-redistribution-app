<?php

namespace App\Modules\Moderation\Enums;

// Issue #12: why someone reported an item. The value is what is saved in reports.reason.
enum ReportReason: string
{
    case UnsafeFood = 'unsafe_food';
    case WrongAllergens = 'wrong_allergens';
    case Inappropriate = 'inappropriate';
    case Spam = 'spam';
    case Other = 'other';

    // The words shown on the report form and in the moderation queue.
    public function label(): string
    {
        return match ($this) {
            self::UnsafeFood => 'Unsafe food',
            self::WrongAllergens => 'Wrong allergen information',
            self::Inappropriate => 'Inappropriate',
            self::Spam => 'Spam',
            self::Other => 'Other',
        };
    }
}
