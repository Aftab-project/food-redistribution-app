<?php

namespace App\Support;

// This file lists the 14 allergen groups that UK food law says must be declared.
// It lives in the shared Support folder because more than one part of the app
// needs it: the allergy profile now, and food listings later.
enum Allergen: string
{
    // Each line is one allergen group.
    // The word on the right is what gets saved in the database.
    case Celery = 'celery';
    case Gluten = 'gluten';
    case Crustaceans = 'crustaceans';
    case Eggs = 'eggs';
    case Fish = 'fish';
    case Lupin = 'lupin';
    case Milk = 'milk';
    case Molluscs = 'molluscs';
    case Mustard = 'mustard';
    case TreeNuts = 'tree_nuts';
    case Peanuts = 'peanuts';
    case Sesame = 'sesame';
    case Soya = 'soya';
    case Sulphites = 'sulphites';

    // Gives the name to show on the screen, using the official UK wording.
    // For example, "gluten" becomes "Cereals containing gluten".
    public function label(): string
    {
        return match ($this) {
            self::Celery => 'Celery',
            self::Gluten => 'Cereals containing gluten',
            self::Crustaceans => 'Crustaceans',
            self::Eggs => 'Eggs',
            self::Fish => 'Fish',
            self::Lupin => 'Lupin',
            self::Milk => 'Milk',
            self::Molluscs => 'Molluscs',
            self::Mustard => 'Mustard',
            self::TreeNuts => 'Tree nuts',
            self::Peanuts => 'Peanuts',
            self::Sesame => 'Sesame',
            self::Soya => 'Soya',
            self::Sulphites => 'Sulphur dioxide and sulphites',
        };
    }

    // Gives back just the saved words for all 14, e.g. ['celery', 'gluten', ...].
    // I use this to check a form only sends real allergen groups.
    public static function values(): array
    {
        return array_map(fn (self $allergen) => $allergen->value, self::cases());
    }
}
