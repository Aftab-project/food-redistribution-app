<?php

namespace App\Modules\Reservations\Services;

/**
 * The outcome of a claim: either a reservation id, or the reason it failed.
 */
final readonly class ClaimResult
{
    private function __construct(
        public bool $succeeded,
        public ?int $reservationId = null,
        public ?string $reason = null,
    ) {}

    public static function success(int $reservationId): self
    {
        return new self(true, reservationId: $reservationId);
    }

    public static function failed(string $reason): self
    {
        return new self(false, reason: $reason);
    }
}
