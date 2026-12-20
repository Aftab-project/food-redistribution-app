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
    // The messages shown when a claim fails.
    public const NOT_FOUND = 'This listing does not exist.';

    public const NONE_LEFT = 'Sorry, there are no portions left.';

    // Which claim method this service uses: naive, lock or atomic.
    private string $strategy;

    // Use the method I'm given (my tests do this to try each one),
    // otherwise use the one set in config/reservations.php.
    public function __construct(?string $strategy = null)
    {
        $this->strategy = $strategy ?? config('reservations.claim_strategy');
    }

    // Claim one portion of a listing for a user, using the chosen method.
    public function claim(int $listingId, int $userId): ClaimResult
    {
        // Send the claim to the right method.
        // If the setting is something I don't recognise, stop with an error.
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
        // Step 1: read the listing.
        $listing = DB::table('experiment_claim_listings')->find($listingId);

        // If it doesn't exist, the claim fails.
        if (! $listing) {
            return ClaimResult::failed(self::NOT_FOUND);
        }

        // If none are left, the claim fails.
        if ($listing->portions_left < 1) {
            return ClaimResult::failed(self::NONE_LEFT);
        }

        // Step 2: make the reservation.
        $reservationId = $this->createReservation($listingId, $userId);

        // Writes the number we read earlier minus one, which may already be out of date.
        DB::table('experiment_claim_listings')
            ->where('id', $listingId)
            ->update(['portions_left' => $listing->portions_left - 1]);

        // The claim worked.
        return ClaimResult::success($reservationId);
    }

    /**
     * Row lock: SELECT ... FOR UPDATE makes other claims on this listing
     * wait until this transaction finishes.
     */
    private function rowLock(int $listingId, int $userId): ClaimResult
    {
        // Do everything in one transaction. The lock is held until it finishes.
        return DB::transaction(function () use ($listingId, $userId) {
            // Read the listing and lock its row.
            // Any other claim on this listing has to wait here until I'm done.
            $listing = DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->lockForUpdate()
                ->first();

            // If it doesn't exist, the claim fails.
            if (! $listing) {
                return ClaimResult::failed(self::NOT_FOUND);
            }

            // If none are left, the claim fails.
            if ($listing->portions_left < 1) {
                return ClaimResult::failed(self::NONE_LEFT);
            }

            // Take one portion off. Nobody else could change it while I held the lock,
            // so the number I read is still right.
            DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->update(['portions_left' => $listing->portions_left - 1]);

            // Make the reservation. The claim worked.
            return ClaimResult::success($this->createReservation($listingId, $userId));
        });
    }

    /**
     * Atomic conditional update: one UPDATE takes a portion only if one is left.
     * If no row changed, the claim failed.
     */
    private function atomic(int $listingId, int $userId): ClaimResult
    {
        // Do it in one transaction, so the portion and the reservation are saved together.
        return DB::transaction(function () use ($listingId, $userId) {
            // Take one portion off, but only if at least one is left.
            // The database does the check and the change in one step, so two claims can't
            // both take the last portion. $changed is how many rows were changed (0 or 1).
            $changed = DB::table('experiment_claim_listings')
                ->where('id', $listingId)
                ->where('portions_left', '>=', 1)
                ->decrement('portions_left');

            // Nothing changed, so the claim failed.
            // Check whether the listing exists, to give the right reason.
            if ($changed === 0) {
                $exists = DB::table('experiment_claim_listings')->where('id', $listingId)->exists();

                return ClaimResult::failed($exists ? self::NONE_LEFT : self::NOT_FOUND);
            }

            // A portion was taken, so make the reservation. The claim worked.
            return ClaimResult::success($this->createReservation($listingId, $userId));
        });
    }

    // Save a new reservation and hand back its number.
    private function createReservation(int $listingId, int $userId): int
    {
        return DB::table('experiment_claim_reservations')->insertGetId([
            'listing_id' => $listingId,
            'user_id' => $userId,
        ]);
    }
}
