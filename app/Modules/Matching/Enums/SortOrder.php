<?php

namespace App\Modules\Matching\Enums;

// The ways the "Find food" page can put listings in order.
// Best match and Nearest need a place to measure from, so they're only used after a search.
// Newest is only used when browsing (before a postcode is entered).
enum SortOrder: string
{
    case Best = 'best';
    case Nearest = 'nearest';
    case Ending = 'ending';
    case Newest = 'newest';

    // The words shown on the page.
    public function label(): string
    {
        return match ($this) {
            self::Best => 'Best match',
            self::Nearest => 'Nearest',
            self::Ending => 'Ending soonest',
            self::Newest => 'Newest',
        };
    }

    // The choices after a search, in the order they're shown. The first is the default.
    public static function forSearch(): array
    {
        return [self::Best, self::Nearest, self::Ending];
    }

    // The choices when browsing. The first is the default.
    public static function forBrowse(): array
    {
        return [self::Newest, self::Ending];
    }

    // Picks the order to use from what was asked for. If it isn't one of the choices for this
    // page (like "Nearest" when there's no place to measure from), the default is used instead.
    public static function pick(?string $value, array $choices): self
    {
        $asked = self::tryFrom((string) $value);

        return in_array($asked, $choices, true) ? $asked : $choices[0];
    }
}
