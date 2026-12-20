<?php

namespace App\Modules\Listings\Enums;

// Issue #6: the two kinds of date on food packaging.
enum DateType: string
{
    // Use-by is about safety. Food past its use-by date can never be listed.
    case UseBy = 'use_by';

    // Best-before is about quality. Food past it can still be listed, with a notice.
    case BestBefore = 'best_before';

    // The name shown on screen.
    public function label(): string
    {
        return match ($this) {
            self::UseBy => 'Use by',
            self::BestBefore => 'Best before',
        };
    }
}
