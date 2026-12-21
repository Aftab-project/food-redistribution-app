<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Issue #11: the community request board. "food_requests" holds what people are looking for,
// and "food_request_matches" remembers which listings each request has already been told about.
return new class extends Migration
{
    // This part runs when I set up or update the database.
    public function up(): void
    {
        Schema::create('food_requests', function (Blueprint $table) {
            // A number that identifies each request.
            $table->id();

            // Who asked. If they delete their account, their requests go too.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // What food they're looking for, in a few words.
            $table->string('title', 80);

            // Any of halal, kosher, vegetarian and vegan. Can be an empty list.
            $table->json('dietary_tags');

            // The postcode for the area, and where it is as a point (longitude, latitude).
            // Only the first part of the postcode (e.g. "SW1A") is ever shown to others.
            $table->string('postcode', 10);
            $table->geography('location', subtype: 'point', srid: 4326);

            // How far from the postcode a listing can be (1, 2, 5 or 10 km).
            $table->unsignedSmallInteger('radius_km');

            // The last day the request is open. The scheduler closes it the day after.
            $table->date('ends_on');

            // "open" or "closed".
            $table->string('status', 20)->default('open');

            // When the row was made and last changed.
            $table->timestamps();

            // The GiST index makes "requests near this point" quick, like listings.
            $table->spatialIndex('location', 'food_requests_location_gist');
        });

        Schema::create('food_request_matches', function (Blueprint $table) {
            // The request and the listing that matched it. If either is deleted, so is this row.
            $table->foreignId('food_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->constrained()->cascadeOnDelete();

            // When the requester was told.
            $table->timestamp('created_at')->nullable();

            // Each request can only match each listing once, so nobody is told twice.
            $table->primary(['food_request_id', 'listing_id']);
        });
    }

    // This part runs if I undo it. It removes both tables.
    public function down(): void
    {
        Schema::dropIfExists('food_request_matches');
        Schema::dropIfExists('food_requests');
    }
};
