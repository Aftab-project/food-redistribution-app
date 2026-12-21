<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Requests\Models\FoodRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<FoodRequest>
 */
// Issue #11: this file makes pretend requests for my tests.
class FoodRequestFactory extends Factory
{
    // Which model this factory makes.
    protected $model = FoodRequest::class;

    // The made-up details every pretend request starts with.
    public function definition(): array
    {
        return [
            // A new pretend user asks, unless a test says who.
            'user_id' => User::factory(),
            'title' => 'Chickpeas',
            'dietary_tags' => [],
            'postcode' => 'SW1A 1AA',
            // The same point in central London as ListingFactory.
            'location' => DB::raw('ST_SetSRID(ST_MakePoint(-0.141588, 51.501009), 4326)'),
            'radius_km' => 2,
            'ends_on' => today()->addDays(7),
            'status' => 'open',
        ];
    }

    // Put the request at another point (longitude first, then latitude).
    public function at(float $longitude, float $latitude): static
    {
        return $this->state(fn () => [
            'location' => DB::raw(sprintf('ST_SetSRID(ST_MakePoint(%F, %F), 4326)', $longitude, $latitude)),
        ]);
    }
}
