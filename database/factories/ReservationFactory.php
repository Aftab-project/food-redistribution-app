<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Listings\Models\Listing;
use App\Modules\Reservations\Enums\ReservationStatus;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
// Issue #8: this file makes pretend reservations for my tests.
// It only adds the row. It doesn't take portions off the listing.
class ReservationFactory extends Factory
{
    // Which model this factory makes.
    protected $model = Reservation::class;

    // The made-up details every pretend reservation starts with.
    public function definition(): array
    {
        return [
            // A new pretend listing and recipient, unless a test says which.
            'listing_id' => Listing::factory(),
            'user_id' => User::factory(),
            'portions' => 1,
            'status' => ReservationStatus::Pending,
        ];
    }

    // A reservation in a given state, e.g. ->status(ReservationStatus::Confirmed).
    public function status(ReservationStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
