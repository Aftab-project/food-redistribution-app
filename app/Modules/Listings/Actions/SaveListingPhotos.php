<?php

namespace App\Modules\Listings\Actions;

use App\Modules\Listings\Models\Listing;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

// Issue #21: this file adds and removes a listing's photos.
// It only runs after the form has been checked (in StoreListingRequest or UpdateListingRequest),
// which makes sure there are never more than 3 photos and each one is a real image.
//
// Every photo is opened and saved again as a new JPEG with PHP's free GD extension.
// That throws away hidden information inside the file, like the GPS location a phone
// adds to photos, which could show where the donor lives. It also shrinks big photos.
class SaveListingPhotos
{
    // The longest side of a saved photo, in pixels. Big enough to see the food clearly.
    private const MAX_SIDE = 1600;

    // JPEG quality from 0 to 100. 85 looks good and keeps files small.
    private const QUALITY = 85;

    // $listing is the listing, $uploads are the new photo files (can be empty),
    // $removeIds are the ids of photos the donor ticked to remove (only on the edit page),
    // $alts are the descriptions of the new photos (same keys as $uploads), and
    // $savedAlts are new descriptions for photos already saved, keyed by photo id.
    public function handle(Listing $listing, array $uploads, array $removeIds = [], array $alts = [], array $savedAlts = []): void
    {
        // 1. Turn every new photo into clean JPEG bytes first. If one can't be read,
        //    stop here before anything is saved or deleted. array_filter skips empty photo boxes.
        $cleaned = array_map(fn (UploadedFile $file) => $this->clean($file), array_filter($uploads));

        // 2. Remove the photos the donor ticked. whereIn on $listing->photos() means only
        //    this listing's own photos can ever be removed.
        foreach ($listing->photos()->whereIn('id', $removeIds)->get() as $photo) {
            Storage::disk('local')->delete($photo->path);
            $photo->delete();
        }

        // 3. Change the descriptions of photos already saved. whereKey on $listing->photos()
        //    means only this listing's own photos can be changed.
        foreach ($savedAlts as $id => $alt) {
            $listing->photos()->whereKey((int) $id)->update(['alt_text' => $this->tidy($alt)]);
        }

        // 4. Save the new photos, each with a random file name in the listing's own folder,
        //    and the description typed next to it (if any).
        foreach ($cleaned as $key => $jpeg) {
            $path = 'listing-photos/'.$listing->id.'/'.Str::uuid().'.jpg';
            Storage::disk('local')->put($path, $jpeg);
            $listing->photos()->create(['path' => $path, 'alt_text' => $this->tidy($alts[$key] ?? null)]);
        }
    }

    // Trim spaces from a description, and save nothing (null) if it's empty,
    // so the listing's title is used instead.
    private function tidy(?string $alt): ?string
    {
        $alt = trim((string) $alt);

        return $alt === '' ? null : $alt;
    }

    // Open one photo, turn it the right way up, shrink it if it's big,
    // and return it as new JPEG bytes with no hidden information.
    private function clean(UploadedFile $file): string
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if (! $image) {
            throw ValidationException::withMessages(['photos' => 'One of the photos couldn\'t be read. Try a different photo.']);
        }

        $image = $this->turnUpright($image, $file);
        $image = $this->shrink($image);

        // Put the photo on a white background, so see-through parts of a PNG don't turn black.
        $canvas = imagecreatetruecolor(imagesx($image), imagesy($image));
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopy($canvas, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));

        // Save it as a JPEG into memory (not a file) and return the bytes.
        ob_start();
        imagejpeg($canvas, null, self::QUALITY);

        return (string) ob_get_clean();
    }

    // Phones often save photos sideways and add a note saying which way is up.
    // That note is thrown away with the rest of the hidden information, so I turn
    // the photo the right way up first.
    private function turnUpright(GdImage $image, UploadedFile $file): GdImage
    {
        // Only JPEG photos have this note.
        if (! in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $orientation = (@exif_read_data($file->getRealPath()) ?: [])['Orientation'] ?? 1;

        // 3 = upside down, 6 = turned left, 8 = turned right. GD turns anticlockwise.
        $degrees = match ((int) $orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $degrees === 0 ? $image : imagerotate($image, $degrees, 0);
    }

    // Make the photo smaller if its longest side is over MAX_SIDE, keeping its shape.
    private function shrink(GdImage $image): GdImage
    {
        $longest = max(imagesx($image), imagesy($image));

        if ($longest <= self::MAX_SIDE) {
            return $image;
        }

        $width = (int) round(imagesx($image) * self::MAX_SIDE / $longest);

        return imagescale($image, $width);
    }
}
