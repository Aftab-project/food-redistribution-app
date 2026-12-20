<?php

namespace App\Modules\Reservations\Services;

/**
 * The outcome of a claim: either a reservation id, or the reason it failed.
 */
final readonly class ClaimResult
{
    // What a result holds: did it work, the reservation number if it did,
    // and the reason if it didn't.
    private function __construct(
        public bool $succeeded,
        public ?int $reservationId = null,
        public ?string $reason = null,
    ) {}

    // Make a result for a claim that worked.
    public static function success(int $reservationId): self
    {
        return new self(true, reservationId: $reservationId);
    }

    // Make a result for a claim that failed.
    public static function failed(string $reason): self
    {
        return new self(false, reason: $reason);
    }
}
