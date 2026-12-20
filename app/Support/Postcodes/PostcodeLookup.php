<?php

namespace App\Support\Postcodes;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

// Issue #6: this file turns a UK postcode into a latitude and longitude.
// It asks postcodes.io (free, no key needed), then saves the answer in the
// postcode_locations table so the same postcode is never looked up twice.
// It lives in Support because other modules (like the request board) will need it too.
class PostcodeLookup
{
    // Gives back ['postcode' => 'SW1A 1AA', 'latitude' => 51.5, 'longitude' => -0.14].
    // If the postcode can't be found, or postcodes.io is down, it throws PostcodeLookupFailed.
    public function find(string $postcode): array
    {
        // Tidy the postcode so "sw1a 1aa" and "SW1A1AA" count as the same one.
        // I save it with no spaces and in capitals.
        $key = strtoupper(str_replace(' ', '', $postcode));

        // Have I looked this postcode up before? If so, use the saved answer.
        $saved = DB::table('postcode_locations')->where('postcode', $key)->first();
        if ($saved) {
            return [
                'postcode' => $saved->display_postcode,
                'latitude' => (float) $saved->latitude,
                'longitude' => (float) $saved->longitude,
            ];
        }

        // Not saved yet, so ask postcodes.io.
        // I wait at most 5 seconds, so a slow service doesn't freeze the page.
        try {
            $response = Http::timeout(5)->get('https://api.postcodes.io/postcodes/'.rawurlencode($key));
        } catch (ConnectionException) {
            // I couldn't reach postcodes.io at all (no internet, or it's down).
            throw PostcodeLookupFailed::serviceDown();
        }

        // 404 means the postcode doesn't exist.
        if ($response->notFound()) {
            throw PostcodeLookupFailed::notFound();
        }

        // Any other error (like 500) means the service is having problems.
        if ($response->failed()) {
            throw PostcodeLookupFailed::serviceDown();
        }

        // Pull out the bits I need from the answer.
        $result = $response->json('result');

        // A few real postcodes have no location (for example some PO boxes).
        // I can't put those on a map, so I treat them as not found.
        if (! isset($result['latitude'], $result['longitude'])) {
            throw PostcodeLookupFailed::notFound();
        }

        // Save the answer so next time I don't need to ask postcodes.io.
        DB::table('postcode_locations')->insert([
            'postcode' => $key,
            'display_postcode' => $result['postcode'],
            'latitude' => $result['latitude'],
            'longitude' => $result['longitude'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Give back the tidy postcode (e.g. "SW1A 1AA") and its coordinates.
        return [
            'postcode' => $result['postcode'],
            'latitude' => (float) $result['latitude'],
            'longitude' => (float) $result['longitude'],
        ];
    }
}
