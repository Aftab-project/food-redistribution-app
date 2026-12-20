<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #6: the table that holds every food listing and its safety details.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            // A number that identifies each listing.
            $table->id();

            // Who posted it. If they delete their account, their listings go too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What the food is.
            $table->string('title', 100);
            $table->text('description');

            // How many portions are on offer.
            $table->unsignedInteger('portions');

            // "use_by" or "best_before", and the date printed on the food.
            $table->string('date_type', 20);
            $table->date('food_date');

            // "contains", "none" or "unknown", and (only for "contains") which of the 14 groups.
            $table->string('allergen_status', 20);
            $table->json('allergens');

            // Any of halal, kosher, vegetarian and vegan. Can be an empty list.
            $table->json('dietary_tags');

            // When the food can be picked up.
            $table->timestamp('pickup_starts_at');
            $table->timestamp('pickup_ends_at');

            // The postcode (shown to everyone) and the exact address (kept private).
            $table->string('postcode', 10);
            $table->string('pickup_address');

            // Where the postcode is, as a point on the earth (longitude, latitude), in metres.
            $table->geography('location', subtype: 'point', srid: 4326);

            // When an individual ticked "this is sealed packaged food or whole raw produce".
            // Empty for food businesses, who don't need to tick it.
            $table->timestamp('sealed_declared_at')->nullable();

            // "active" or "withdrawn".
            $table->string('status', 20)->default('active');

            // When the row was made and last changed.
            $table->timestamps();

            // The GiST index lets search skip listings that are far away (see experiment #2).
            $table->spatialIndex('location', 'listings_location_gist');
        });
    }

    // This part runs if I undo it. It removes the table.
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
