<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Enums\DateType;
use App\Modules\Listings\Models\Listing;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\DB;

/**
 * @extends Factory<Listing>
 */
// Issue #6: this file makes pretend listings for my tests.
class ListingFactory extends Factory
{
    // Which model this factory makes.
    protected $model = Listing::class;

    // The made-up details every pretend listing starts with.
    public function definition(): array
    {
        return [
            // A new pretend user posts it, unless a test says who.
            'user_id' => User::factory(),
            'title' => 'Tins of chickpeas',
            'description' => 'Four unopened tins.',
            'portions' => 4,
            // Use-by in three days' time, so it's still fine.
            'date_type' => DateType::UseBy,
            'food_date' => today()->addDays(3),
            'allergen_status' => AllergenStatus::None,
            'allergens' => [],
            'dietary_tags' => ['vegan'],
            // Pickup tomorrow between 10am and noon.
            'pickup_starts_at' => today()->addDay()->setTime(10, 0),
            'pickup_ends_at' => today()->addDay()->setTime(12, 0),
            'postcode' => 'SW1A 1AA',
            'pickup_address' => '10 Secret Street, London',
            // A point in central London (longitude first, then latitude).
            'location' => DB::raw('ST_SetSRID(ST_MakePoint(-0.141588, 51.501009), 4326)'),
            'sealed_declared_at' => now(),
        ];
    }
}
