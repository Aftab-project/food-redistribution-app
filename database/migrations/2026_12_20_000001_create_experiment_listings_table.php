<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Experiment only (issue #2): a cut-down listings table for the radius search benchmark.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('experiment_listings', function (Blueprint $table) {
            $table->id();
            // A point on the earth (longitude, latitude), measured in metres.
            $table->geography('location', subtype: 'point', srid: 4326);
            $table->timestamp('expires_at');
            $table->unsignedInteger('quantity');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('experiment_listings');
    }
};
