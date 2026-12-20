<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

// Every test in tests/Feature and in the modules gets a fresh, empty database.
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', '../app/Modules');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

// An example check that came with Pest. I don't use it yet.
expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

// An example helper that came with Pest. I don't use it yet.
function something()
{
    // ..
}

// Issue #6: a filled-in "List food" form that passes every rule.
// A test can change any part, e.g. listingFormData(['portions' => 0]).
function listingFormData(array $overrides = []): array
{
    return array_merge([
        'title' => 'Tins of chickpeas',
        'description' => 'Four unopened tins.',
        'portions' => 4,
        'date_type' => 'use_by',
        'food_date' => today()->addDays(3)->toDateString(),
        'allergen_status' => 'none',
        'dietary_tags' => ['vegan'],
        'pickup_starts_at' => today()->addDay()->setTime(10, 0)->format('Y-m-d H:i'),
        'pickup_ends_at' => today()->addDay()->setTime(12, 0)->format('Y-m-d H:i'),
        'postcode' => 'sw1a 1aa',
        'pickup_address' => '10 Secret Street, London',
        'sealed_declaration' => '1',
    ], $overrides);
}

// Issue #6: pretend to be postcodes.io, so tests never use the real internet.
// SW1A 1AA is a real postcode; anything else gets "not found".
function fakePostcodesIo(): void
{
    Http::preventStrayRequests();
    Http::fake([
        'api.postcodes.io/postcodes/SW1A1AA' => Http::response([
            'status' => 200,
            'result' => ['postcode' => 'SW1A 1AA', 'latitude' => 51.501009, 'longitude' => -0.141588],
        ]),
        'api.postcodes.io/*' => Http::response(['status' => 404, 'error' => 'Invalid postcode'], 404),
    ]);
}
