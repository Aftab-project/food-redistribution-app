<?php

namespace App\Modules\Listings\Actions;

use App\Models\User;
use App\Modules\Accounts\Enums\Role;
use App\Modules\Listings\Enums\AllergenStatus;
use App\Modules\Listings\Models\Listing;
use App\Support\Postcodes\PostcodeLookup;
use App\Support\Postcodes\PostcodeLookupFailed;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Issue #6: this file saves a new listing, or changes an existing one.
// It only runs after the form has been checked (in StoreListingRequest or UpdateListingRequest).
class SaveListing
{
    // Laravel gives me the postcode lookup automatically.
    public function __construct(private PostcodeLookup $postcodes) {}

    // $donor is the person saving, $data is the checked form,
    // and $listing is the listing to change (or empty for a new one).
    public function handle(User $donor, array $data, ?Listing $listing = null): Listing
    {
        // Turn the postcode into coordinates. If that fails, send them back to the form
        // with a friendly message under the postcode box, and save nothing.
        try {
            $place = $this->postcodes->find($data['postcode']);
        } catch (PostcodeLookupFailed $e) {
            throw ValidationException::withMessages(['postcode' => $e->getMessage()]);
        }

        // Start a new listing for this donor, or use the one being edited.
        $listing ??= new Listing;
        $listing->user_id = $donor->id;

        // Copy in the form answers.
        $listing->fill([
            'title' => $data['title'],
            'description' => $data['description'],
            'portions' => $data['portions'],
            'date_type' => $data['date_type'],
            'food_date' => $data['food_date'],
            'allergen_status' => $data['allergen_status'],
            // Only keep ticked allergens when they chose "it contains some".
            'allergens' => $data['allergen_status'] === AllergenStatus::Contains->value
                ? array_values(array_unique($data['allergens']))
                : [],
            'dietary_tags' => array_values(array_unique($data['dietary_tags'] ?? [])),
            'pickup_starts_at' => $data['pickup_starts_at'],
            'pickup_ends_at' => $data['pickup_ends_at'],
            // Save the tidy postcode from postcodes.io, e.g. "SW1A 1AA".
            'postcode' => $place['postcode'],
            'pickup_address' => $data['pickup_address'],
        ]);

        // Save the location as a PostGIS point. Longitude goes first, then latitude.
        // The numbers come from postcodes.io as floats, and %F makes sure only a number goes in.
        $listing->location = DB::raw(sprintf(
            'ST_SetSRID(ST_MakePoint(%F, %F), 4326)',
            $place['longitude'],
            $place['latitude'],
        ));

        // Individuals ticked the "sealed or whole raw produce" box, so record when.
        // Food businesses don't tick it, so it stays empty for them.
        $listing->sealed_declared_at = $donor->role === Role::Individual ? now() : null;

        // Save it to the database.
        $listing->save();

        // Load it again so the location is read back from the database
        // instead of staying as the bit of SQL above.
        return $listing->refresh();
    }
}
