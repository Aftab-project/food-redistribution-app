<?php

namespace App\Modules\Reservations\Enums;

// Issue #8: the states a reservation can be in. The value is what is saved in reservations.status.
// The allowed changes between states are all in allowedNext() below, and nowhere else.
enum ReservationStatus: string
{
    // The recipient has reserved it. The donor hasn't confirmed yet.
    case Pending = 'pending';

    // The donor confirmed. The recipient can now see the pickup address.
    case Confirmed = 'confirmed';

    // The donor marked the food as picked up.
    case Collected = 'collected';

    // The recipient or the donor cancelled it before pickup.
    case Cancelled = 'cancelled';

    // The recipient didn't turn up in the pickup window (set by the scheduler in #9).
    case NoShow = 'no_show';

    // The food reached its use-by date first (set by the scheduler in #9).
    case Expired = 'expired';

    // THE ONE PLACE that says which changes are allowed from each state.
    // Collected, Cancelled, NoShow and Expired are final: nothing can follow them.
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled, self::Expired],
            self::Confirmed => [self::Collected, self::Cancelled, self::NoShow, self::Expired],
            self::Collected, self::Cancelled, self::NoShow, self::Expired => [],
        };
    }

    // Can a reservation in this state change to $next? Yes or no.
    public function canChangeTo(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    // Do the portions go back on the listing when a reservation ends up in this state?
    // Yes for a cancel or a no-show, so someone else can reserve them.
    public function returnsPortions(): bool
    {
        return in_array($this, [self::Cancelled, self::NoShow], true);
    }

    // The name shown on the pages.
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for the donor to confirm',
            self::Confirmed => 'Confirmed',
            self::Collected => 'Collected',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'Not collected',
            self::Expired => 'Expired',
        };
    }
}
