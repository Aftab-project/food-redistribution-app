<?php

namespace App\Modules\Reservations\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Claims one portion of a listing for a user (issue #3 experiment).
 *
 * The strategy comes from config('reservations.claim_strategy'):
 * 'atomic' (default), 'lock' or 'naive'. Uses the experiment_claim_* tables.
 */
class ClaimService
{
    public const NOT_FOUND = 'This listing does not exist.';

    public const NONE_LEFT = 'Sorry, there are no portions left.';

    private string $strategy;

    public function __construct(?string $strategy = null)
    {
        $this->strategy = $strategy ?? config('reservations.claim_strategy');
    }

    public function claim(int $listingId, int $userId): ClaimResult
    {
        return match ($this->strategy) {
            'naive' => $this->naive($listingId, $userId),
            'lock' => $this->rowLock($listingId, $userId),
            'atomic' => $this->atomic($listingId, $userId),
            default => throw new InvalidArgumentException("Unknown claim strategy: {$this->strategy}"),
        };
    }

    /**
     * Naive read-then-write. NOT safe: two claims can read the same number
     * at the same time and both succeed. Experiment only.
     */
    private function naive(int $listingId, int $userId): ClaimResult
    {
        $listing = DB::table('experiment_claim_listings')->find($listingId);

        if (! $listing) {
            return ClaimResult::failed(self::NOT_FOUND);
        }

        if ($listing->portions_left < 1) {
            return ClaimResult::failed(self::NONE_LEFT);
        }

        $reservationId = $this->createReservation($listingId, $userId);

        // Writes the number we read earlier minus one, which may already be out of date.
        DB::table('experiment_claim_listings')
            ->where('id', $listingId)
            ->update(['portions_left' => $listing->portions_left - 1]);

        return ClaimResult::success($reservationId);
    }

    /**
     * Row lock: SELECT ... FOR UPDATE makes other claims on this listing
     * wait until this transaction finishes.
     */
    private function rowLock(int $listingId, int $userId): ClaimResult
    {
        return DB::transaction(function () use ($listingId, $userId) {
            $listing = DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->lockForUpdate()
                ->first();

            if (! $listing) {
                return ClaimResult::failed(self::NOT_FOUND);
            }

            if ($listing->portions_left < 1) {
                return ClaimResult::failed(self::NONE_LEFT);
            }

            DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->update(['portions_left' => $listing->portions_left - 1]);

            return ClaimResult::success($this->createReservation($listingId, $userId));
        });
    }

    /**
     * Atomic conditional update: one UPDATE takes a portion only if one is left.
     * If no row changed, the claim failed.
     */
    private function atomic(int $listingId, int $userId): ClaimResult
    {
        return DB::transaction(function () use ($listingId, $userId) {
            $changed = DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->where('portions_left', '>=', 1)
                ->decrement('portions_left');

            if ($changed === 0) {
                $exists = DB::table('experiment_claim_listings')->where('id', $listingId)->exists();

                return ClaimResult::failed($exists ? self::NONE_LEFT : self::NOT_FOUND);
            }

            return ClaimResult::success($this->createReservation($listingId, $userId));
        });
    }

    private function createReservation(int $listingId, int $userId): int
    {
        return DB::table('experiment_claim_reservations')->insertGetId([
            'listing_id' => $listingId,
            'user_id' => $userId,
        ]);
    }
}
