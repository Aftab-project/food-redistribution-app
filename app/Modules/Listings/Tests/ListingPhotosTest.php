<?php

use App\Models\User;
use App\Modules\Listings\Enums\ListingStatus;
use App\Modules\Listings\Models\Listing;
use App\Modules\Listings\Models\ListingPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// Issue #21: photos on listings. Up to 3, optional, re-saved without hidden information,
// stored privately and only shown to people who can see the listing.

// Every test uses the pretend postcodes.io and a pretend private disk,
// so no real files are written.
beforeEach(function () {
    fakePostcodesIo();
    Storage::fake('local');
});

// A JPEG with a hidden "GPS" note inside it, like phones add. The note is put in an
// APP1 block straight after the start of the file, which is where phones put it.
function jpegWithHiddenLocation(): UploadedFile
{
    $jpeg = UploadedFile::fake()->image('photo.jpg', 800, 600)->getContent();
    $note = "Exif\0\0GPS-SECRET-51.5010,-0.1416";
    $block = "\xFF\xE1".pack('n', strlen($note) + 2).$note;

    return UploadedFile::fake()->createWithContent('photo.jpg', substr($jpeg, 0, 2).$block.substr($jpeg, 2));
}

// Saves a listing with one photo for the given donor and gives back the listing.
function listingWithPhoto(?User $donor = null): Listing
{
    $donor ??= User::factory()->create();
    test()->actingAs($donor)->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->image('a.jpg')],
    ]));

    return Listing::latest('id')->first();
}

it('saves up to 3 photos with a new listing', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [
            UploadedFile::fake()->image('a.jpg'),
            UploadedFile::fake()->image('b.png'),
            UploadedFile::fake()->image('c.webp'),
        ],
    ]))->assertSessionHasNoErrors();

    $listing = Listing::first();

    expect($listing->photos)->toHaveCount(3);
    foreach ($listing->photos as $photo) {
        // Each one is saved as a JPEG in the listing's own private folder.
        expect($photo->path)->toStartWith('listing-photos/'.$listing->id.'/')->toEndWith('.jpg');
        Storage::disk('local')->assertExists($photo->path);
    }
});

it('still saves a listing with no photos', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData())
        ->assertSessionHasNoErrors();

    expect(Listing::first()->photos)->toHaveCount(0);
});

it('removes hidden information like the GPS location from photos', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [jpegWithHiddenLocation()],
    ]))->assertSessionHasNoErrors();

    $saved = Storage::disk('local')->get(ListingPhoto::first()->path);

    expect($saved)->not->toContain('GPS-SECRET')
        // It's still a JPEG (they always start with these two bytes).
        ->and(substr($saved, 0, 2))->toBe("\xFF\xD8");
});

it('shrinks big photos to 1600 pixels on the longest side', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->image('big.jpg', 3200, 1600)],
    ]));

    [$width, $height] = getimagesizefromstring(Storage::disk('local')->get(ListingPhoto::first()->path));

    expect($width)->toBe(1600)->and($height)->toBe(800);
});

it('rejects more than 3 photos', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 4)),
    ]))->assertSessionHasErrors('photos');

    expect(Listing::count())->toBe(0);
});

it('rejects files that are not JPEG, PNG or WebP images', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf')],
    ]))->assertSessionHasErrors('photos.0');

    expect(Listing::count())->toBe(0);
});

it('rejects photos over 5 MB', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->image('huge.jpg')->size(6000)],
    ]))->assertSessionHasErrors('photos.0');

    expect(Listing::count())->toBe(0);
});

it('lets the donor remove a photo when editing', function () {
    $listing = listingWithPhoto();
    $photo = $listing->photos->first();

    $this->actingAs($listing->donor)->put(route('listings.update', $listing), listingFormData([
        'remove_photos' => [$photo->id],
    ]))->assertSessionHasNoErrors();

    expect($listing->photos()->count())->toBe(0);
    Storage::disk('local')->assertMissing($photo->path);
});

it('does not allow more than 3 photos in total when editing', function () {
    $listing = listingWithPhoto();

    $this->actingAs($listing->donor)->put(route('listings.update', $listing), listingFormData([
        'photos' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 3)),
    ]))->assertSessionHasErrors('photos');

    expect($listing->photos()->count())->toBe(1);
});

it('does not let a donor remove a photo from someone else\'s listing', function () {
    $theirs = listingWithPhoto();
    $mine = listingWithPhoto();
    $theirPhoto = $theirs->photos->first();

    $this->actingAs($mine->donor)->put(route('listings.update', $mine), listingFormData([
        'remove_photos' => [$theirPhoto->id],
    ]))->assertSessionHasErrors('remove_photos.0');

    Storage::disk('local')->assertExists($theirPhoto->path);
    expect(ListingPhoto::find($theirPhoto->id))->not->toBeNull();
});

it('shows a photo to anyone who can see the listing', function () {
    $listing = listingWithPhoto();
    $url = route('listings.photos.show', [$listing, $listing->photos->first()]);

    $this->actingAs($listing->donor)->get($url)->assertOk();
    $this->actingAs(User::factory()->create())->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('hides the photos of a withdrawn listing from other people', function () {
    $listing = listingWithPhoto();
    $listing->forceFill(['status' => ListingStatus::Withdrawn])->save();
    $url = route('listings.photos.show', [$listing, $listing->photos->first()]);

    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
    // The donor can still see their own.
    $this->actingAs($listing->donor)->get($url)->assertOk();
});

it('needs people to be logged in to see a photo', function () {
    $listing = listingWithPhoto();
    auth()->logout();

    $this->get(route('listings.photos.show', [$listing, $listing->photos->first()]))->assertRedirect('/login');
});

it('does not show a photo through another listing\'s address', function () {
    $listing = listingWithPhoto();
    $other = listingWithPhoto();

    $this->actingAs($other->donor)
        ->get(route('listings.photos.show', [$other, $listing->photos->first()]))
        ->assertNotFound();
});

it('shows the photos on the listing page and in search results with alt text', function () {
    $listing = listingWithPhoto();
    $url = route('listings.photos.show', [$listing, $listing->photos->first()]);
    $viewer = User::factory()->create();

    $this->actingAs($viewer)->get(route('listings.show', $listing))
        ->assertSee($url, false)
        ->assertSee('alt="Tins of chickpeas"', false);

    $this->actingAs($viewer)->get(route('search.results', ['postcode' => 'SW1A 1AA', 'radius' => 2]))
        ->assertSee($url, false)
        ->assertSee('alt="Tins of chickpeas"', false);
});

it('includes photo links in the data export', function () {
    $listing = listingWithPhoto();

    $data = $this->actingAs($listing->donor)->get(route('account.export.download'))->json();

    expect($data['listings'][0]['photos'][0]['url'])
        ->toBe(route('listings.photos.show', [$listing, $listing->photos->first()]));
});

it('deletes the photo files when the account is deleted', function () {
    $listing = listingWithPhoto();
    $path = $listing->photos->first()->path;

    $this->actingAs($listing->donor)->delete('/profile', ['password' => 'password'])
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($path);
    expect(ListingPhoto::count())->toBe(0);
});

it('saves the description typed next to each photo, and uses the title when it is empty', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        'photo_alts' => ['  Four tins of chickpeas, front of the pack  ', ''],
    ]))->assertSessionHasNoErrors();

    [$first, $second] = Listing::first()->photos;

    // Spaces are trimmed, and an empty description is saved as nothing.
    expect($first->alt_text)->toBe('Four tins of chickpeas, front of the pack')
        ->and($first->altText())->toBe('Four tins of chickpeas, front of the pack')
        ->and($second->alt_text)->toBeNull()
        ->and($second->altText())->toBe('Tins of chickpeas');

    $this->get(route('listings.show', Listing::first()))
        ->assertSee('alt="Four tins of chickpeas, front of the pack"', false)
        ->assertSee('alt="Tins of chickpeas"', false);
});

it('ignores empty photo boxes', function () {
    // The browser sends empty file boxes as nothing, so photos[1] is empty here.
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [0 => UploadedFile::fake()->image('a.jpg'), 1 => null],
        'photo_alts' => [0 => 'A bag of apples', 1 => ''],
    ]))->assertSessionHasNoErrors();

    $photos = Listing::first()->photos;

    expect($photos)->toHaveCount(1)
        ->and($photos->first()->alt_text)->toBe('A bag of apples');
});

it('rejects photo descriptions over 150 characters', function () {
    $this->actingAs(User::factory()->create())->post(route('listings.store'), listingFormData([
        'photos' => [UploadedFile::fake()->image('a.jpg')],
        'photo_alts' => [str_repeat('a', 151)],
    ]))->assertSessionHasErrors('photo_alts.0');

    expect(Listing::count())->toBe(0);
});

it('lets the donor change the description of a saved photo, but only on their own listing', function () {
    $theirs = listingWithPhoto();
    $mine = listingWithPhoto();
    $myPhoto = $mine->photos->first();
    $theirPhoto = $theirs->photos->first();

    $this->actingAs($mine->donor)->put(route('listings.update', $mine), listingFormData([
        'saved_photo_alts' => [$myPhoto->id => 'Close-up of the use-by date', $theirPhoto->id => 'Changed by someone else'],
    ]))->assertSessionHasNoErrors();

    expect($myPhoto->fresh()->alt_text)->toBe('Close-up of the use-by date')
        ->and($theirPhoto->fresh()->alt_text)->toBeNull();
});
