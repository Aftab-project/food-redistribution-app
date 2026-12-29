<?php

namespace App\Modules\Reservations\Actions;

use App\Models\User;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Notifications\ReservationMade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

// Issue #8: reserves some portions of a real listing for a user.
// listings.portions is the number still available, so a claim takes portions off it.
//
// It uses the same three methods as the #3 experiment, picked by
// config('reservations.claim_strategy'). The default is 'atomic'.
// ReservationPolicy has already checked the person is allowed to reserve this listing.
class ClaimPortions
{
    // The message shown when there aren't enough portions (or the food has just gone).
    public const NOT_ENOUGH = 'Sorry, there aren\'t enough portions left for that.';

    // Which claim method to use. My tests can pass one in to try each method.
    private string $strategy;

    public function __construct(?string $strategy = null)
    {
        $this->strategy = $strategy ?? config('reservations.claim_strategy');
    }

    // Reserve $portions of $listing for $user. Gives back the new Pending reservation,
    // or stops with a form error if there aren't enough portions.
    public function handle(Listing $listing, User $user, int $portions): Reservation
    {
        // Send the claim to the right method. Stop if the setting is something I don't know.
        $claimed = match ($this->strategy) {
            'naive' => $this->naive($listing->id, $user, $portions),
            'lock' => $this->rowLock($listing->id, $user, $portions),
            'atomic' => $this->atomic($listing->id, $user, $portions),
            default => throw new InvalidArgumentException("Unknown claim strategy: {$this->strategy}"),
        };

        // No reservation means the claim failed, so show a message by the portions box.
        if (! $claimed) {
            throw ValidationException::withMessages(['portions' => self::NOT_ENOUGH]);
        }

        // Issue #10: a new reservation isn't a change of state, so it's sent from here.
        // Tell the donor someone has reserved their food.
        $claimed->listing->donor->notify(new ReservationMade($claimed));

        return $claimed;
    }

    /**
     * Atomic conditional update (the default): one UPDATE takes the portions only if
     * enough are left and the listing can still be reserved. If no row changed, it failed.
     */
    private function atomic(int $listingId, User $user, int $portions): ?Reservation
    {
        // One transaction, so the portions and the reservation are saved together.
        return DB::transaction(function () use ($listingId, $user, $portions) {
            // The database checks and changes in one step, so two claims can't both take
            // the last portions. $changed is how many rows were changed (0 or 1).
            $changed = Listing::query()
                ->whereKey($listingId)
                ->where('portions', '>=', $portions)
                ->where(fn (Builder $query) => $this->stillReservable($query))
                ->decrement('portions', $portions);

            // Nothing changed, so the claim failed.
            if ($changed === 0) {
                return null;
            }

            // The portions were taken, so make the reservation.
            return $this->createReservation($listingId, $user, $portions);
        });
    }

    /**
     * Row lock: SELECT ... FOR UPDATE makes other claims on this listing wait
     * until this transaction finishes.
     */
    private function rowLock(int $listingId, User $user, int $portions): ?Reservation
    {
        return DB::transaction(function () use ($listingId, $user, $portions) {
            // Read the listing and lock its row. Other claims on it wait here until I'm done.
            $listing = Listing::query()->lockForUpdate()->find($listingId);

            // Stop if it's gone, can't be reserved now, or hasn't got enough left.
            if (! $this->canTake($listing, $portions)) {
                return null;
            }

            // Take the portions off. Nobody else could change it while I held the lock.
            Listing::query()->whereKey($listingId)->update(['portions' => $listing->portions - $portions]);

            return $this->createReservation($listingId, $user, $portions);
        });
    }

    /**
     * Naive read-then-write. NOT safe: two claims can read the same number at the
     * same time and both succeed. Experiment only, never the default.
     */
    private function naive(int $listingId, User $user, int $portions): ?Reservation
    {
        // Step 1: read the listing (no lock).
        $listing = Listing::query()->find($listingId);

        if (! $this->canTake($listing, $portions)) {
            return null;
        }

        // Step 2: write the number I read earlier, minus the portions. It may be out of date.
        Listing::query()->whereKey($listingId)->update(['portions' => $listing->portions - $portions]);

        return $this->createReservation($listingId, $user, $portions);
    }

    // The rules for "can still be reserved", written as SQL for the atomic update:
    // still active, not use-by food past its date (the use-by day itself is OK),
    // and the pickup window hasn't ended.
    private function stillReservable(Builder $query): void
    {
        $query->where('status', ListingStatus::Active->value)
            ->where('pickup_ends_at', '>=', now())
            ->where(function (Builder $query) {
                $query->where('date_type', DateType::BestBefore->value)
                    ->orWhereDate('food_date', '>=', today());
            });
    }

    // The same rules in PHP, for the lock and naive methods, plus "enough portions left".
    private function canTake(?Listing $listing, int $portions): bool
    {
        return $listing !== null
            && $listing->isActive()
            && ! $listing->isPastUseBy()
            && ! $listing->hasPickupEnded()
            && $listing->portions >= $portions;
    }

    // Save a new Pending reservation and give it back.
    private function createReservation(int $listingId, User $user, int $portions): Reservation
    {
        $reservation = new Reservation;
        $reservation->listing_id = $listingId;
        $reservation->user_id = $user->id;
        $reservation->portions = $portions;
        $reservation->status = ReservationStatus::Pending;
        $reservation->save();

        return $reservation;
    }
}
