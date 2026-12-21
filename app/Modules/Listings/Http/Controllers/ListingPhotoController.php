<?php

namespace App\Modules\Listings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Issue #21: sends a listing's photo to the browser.
// Photos are stored privately, so this is the only way to see one. Whoever can see
// the listing (ListingPolicy::view) can see its photos; nobody else can.
class ListingPhotoController extends Controller
{
    public function show(Listing $listing, ListingPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $listing);

        // "private" stops shared caches keeping a copy; nosniff stops the browser
        // treating the file as anything other than an image.
        return Storage::disk('local')->response($photo->path, headers: [
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
