{{-- Issue #6: the listing form, shared by the "List food" and "Edit listing" pages.
     $listing is empty on the "List food" page and filled in on the edit page.
     old() puts back what they typed if the form is sent back with an error.
     The form is split into sections (about the food, date and allergens, photos, pickup and,
     for individuals, the confirmation), so it doesn't feel like one long list. --}}
@csrf

<x-form-section :heading="__('About the food')" :hint="__('What it is and how much there is.')">

{{-- Title --}}
<div>
    <x-label for="title" :value="__('Title')" />
    <x-input id="title" name="title" type="text" class="mt-1 w-full" maxlength="100" required
                  aria-describedby="title-hint"
                  :value="old('title', $listing?->title)" />
    <x-hint id="title-hint">{{ __('Keep it short, like "4 tins of chickpeas" or "Bag of apples".') }}</x-hint>
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

{{-- Description --}}
<div>
    <x-label for="description" :value="__('Description')" />
    <x-textarea id="description" name="description" rows="4" maxlength="2000" required class="mt-1" aria-describedby="description-hint">{{ old('description', $listing?->description) }}</x-textarea>
    <x-hint id="description-hint">{{ __('Say how it\'s packed and anything else people should know.') }}</x-hint>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

{{-- Portions --}}
<div>
    <x-label for="portions" :value="__('Number of portions')" />
    <x-input id="portions" name="portions" type="number" min="1" max="1000" class="mt-1 w-32" required
                  aria-describedby="portions-hint"
                  :value="old('portions', $listing?->portions)" />
    <x-hint id="portions-hint">{{ __('People reserve one or more portions, so split it into the amounts you\'d give out.') }}</x-hint>
    <x-input-error :messages="$errors->get('portions')" class="mt-2" />
</div>

</x-form-section>

<x-form-section :heading="__('Date and allergens')" :hint="__('Copy these from the pack, so people can choose safely.')">
{{-- Date type: use-by or best-before. Grouped so screen readers know they go together. --}}
<fieldset>
    <legend class="block text-base font-bold text-gray-900">{{ __('Which date is on the food?') }}</legend>
    <div class="mt-1">
        @foreach ($dateTypes as $dateType)
            <x-label inline for="date_type_{{ $dateType->value }}">
                <x-checkbox type="radio" id="date_type_{{ $dateType->value }}" name="date_type" value="{{ $dateType->value }}" required
                            :checked="old('date_type', $listing?->date_type?->value) === $dateType->value" />
                <span>{{ $dateType->label() }}</span>
            </x-label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('date_type')" class="mt-2" />
</fieldset>

{{-- The date itself --}}
<div>
    <x-label for="food_date" :value="__('Date on the food')" />
    <x-input id="food_date" name="food_date" type="date" class="mt-1" required
                  aria-describedby="food-date-hint"
                  :value="old('food_date', $listing?->food_date?->format('Y-m-d'))" />
    <x-hint id="food-date-hint">{{ __('Food past its use-by date can\'t be listed. Food past its best-before date can, and we\'ll show a notice.') }}</x-hint>
    <x-input-error :messages="$errors->get('food_date')" class="mt-2" />
</div>

{{-- Allergens. Alpine remembers which option is picked, so the 14 tick boxes
     only show when they choose "It contains some of the 14 allergens". --}}
<fieldset x-data="{ status: @js(old('allergen_status', $listing?->allergen_status?->value)) }">
    <legend class="block text-base font-bold text-gray-900">{{ __('Allergens') }}</legend>
    <div class="mt-1">
        @foreach ($allergenStatuses as $status)
            <x-label inline for="allergen_status_{{ $status->value }}">
                <x-checkbox type="radio" id="allergen_status_{{ $status->value }}" name="allergen_status" value="{{ $status->value }}" required
                            x-model="status"
                            :checked="old('allergen_status', $listing?->allergen_status?->value) === $status->value" />
                <span>{{ $status->label() }}</span>
            </x-label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('allergen_status')" class="mt-2" />

    {{-- The 14 allergen groups. Only shown for "It contains some". --}}
    <div x-show="status === 'contains'" class="mt-3">
        <p class="text-base text-gray-800">{{ __('Tick every allergen it contains:') }}</p>
        <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($allergens as $allergen)
                <x-label inline chip for="allergen_{{ $allergen->value }}">
                    {{-- :disabled stops hidden boxes being sent if they switch to another option.
                         It has two colons here because a single colon on a Blade component means PHP;
                         Blade turns "::disabled" into Alpine's ":disabled". --}}
                    <x-checkbox id="allergen_{{ $allergen->value }}" name="allergens[]" value="{{ $allergen->value }}"
                                ::disabled="status !== 'contains'"
                                :checked="in_array($allergen->value, old('allergens', $listing?->allergens ?? []))" />
                    <span>{{ $allergen->label() }}</span>
                </x-label>
            @endforeach
        </div>
    </div>
    <x-input-error :messages="$errors->get('allergens')" class="mt-2" />
    <x-input-error :messages="$errors->get('allergens.*')" class="mt-2" />

    {{-- A warning straight away if they pick "I don't know" --}}
    <div x-show="status === 'unknown'" class="mt-3">
        <x-alert type="error" role="note">
            <p>{{ __('People will see a clear warning that the allergens are unknown.') }}</p>
        </x-alert>
    </div>
</fieldset>

{{-- Dietary tags (optional) --}}
<fieldset>
    <legend class="block text-base font-bold text-gray-900">{{ __('Dietary tags (optional)') }}</legend>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($dietaryTags as $tag)
            <x-label inline chip for="dietary_{{ $tag->value }}">
                <x-checkbox id="dietary_{{ $tag->value }}" name="dietary_tags[]" value="{{ $tag->value }}"
                            :checked="in_array($tag->value, old('dietary_tags', $listing?->dietary_tags ?? []))" />
                <span>{{ $tag->label() }}</span>
            </x-label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('dietary_tags.*')" class="mt-2" />
</fieldset>

</x-form-section>

<x-form-section :heading="__('Pickup')" :hint="__('When and where people can collect it.')">
{{-- Pickup window: start and end --}}
<fieldset>
    <legend class="block text-base font-bold text-gray-900">{{ __('Pickup window') }}</legend>
    <div class="mt-2 flex flex-wrap gap-4">
        <div>
            <x-label for="pickup_starts_at" :value="__('From')" />
            <x-input id="pickup_starts_at" name="pickup_starts_at" type="datetime-local" class="mt-1" required
                          :value="old('pickup_starts_at', $listing?->pickup_starts_at?->format('Y-m-d\TH:i'))" />
            <x-input-error :messages="$errors->get('pickup_starts_at')" class="mt-2" />
        </div>
        <div>
            <x-label for="pickup_ends_at" :value="__('Until')" />
            <x-input id="pickup_ends_at" name="pickup_ends_at" type="datetime-local" class="mt-1" required
                          :value="old('pickup_ends_at', $listing?->pickup_ends_at?->format('Y-m-d\TH:i'))" />
            <x-input-error :messages="$errors->get('pickup_ends_at')" class="mt-2" />
        </div>
    </div>
</fieldset>

{{-- Postcode --}}
<div>
    <x-label for="postcode" :value="__('Postcode')" />
    <x-input id="postcode" name="postcode" type="text" class="mt-1 w-40" maxlength="10" required autocomplete="postal-code" aria-describedby="postcode-hint"
                  :value="old('postcode', $listing?->postcode)" />
    <x-hint id="postcode-hint">{{ __('People can see your postcode area on the listing.') }}</x-hint>
    <x-input-error :messages="$errors->get('postcode')" class="mt-2" />
</div>

{{-- The exact pickup address. Kept private. --}}
<div>
    <x-label for="pickup_address" :value="__('Exact pickup address')" />
    <x-input id="pickup_address" name="pickup_address" type="text" class="mt-1 w-full" maxlength="255" required autocomplete="street-address" aria-describedby="address-hint"
                  :value="old('pickup_address', $listing?->pickup_address)" />
    <x-hint id="address-hint" class="flex items-center gap-1">
        <x-icon name="shield-check" class="h-4 w-4 shrink-0" />
        {{ __('This stays private. Only the person whose reservation you confirm will see it.') }}
    </x-hint>
    <x-input-error :messages="$errors->get('pickup_address')" class="mt-2" />
</div>

</x-form-section>

<x-form-section :heading="__('Photos')" :hint="__('Optional, but photos help people see what they\'re getting.')">
{{-- Issue #21: photos (optional, up to 3). On the edit page the saved photos show first,
     each with its description and a "Remove this photo" tick box. Then there's one box for
     each photo they can still add, each with an optional description for screen readers. --}}
@php($savedCount = $listing?->photos->count() ?? 0)
<fieldset>
    {{-- The section heading already says "Photos", so the legend is for screen readers only --}}
    <legend class="sr-only">{{ __('Photos (optional)') }}</legend>
    <p id="photos-help" class="mt-1 text-sm text-gray-700">
        {{ __('Add up to 3 photos of the food, like the pack, the date and the allergen label. JPEG, PNG or WebP, up to 5 MB each. Don\'t show people\'s faces or your address.') }}
    </p>
    <p id="photo-alt-help" class="mt-1 text-sm text-gray-700">
        {{ __('You can describe each photo for people who use screen readers, like "Two tins of chickpeas, front of the pack". If you leave it empty, we use the listing title.') }}
    </p>

    {{-- The photos already saved (edit page only) --}}
    @if ($savedCount > 0)
        <ul class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach ($listing->photos as $photo)
                <li class="space-y-2">
                    <img src="{{ route('listings.photos.show', [$listing, $photo]) }}" alt="{{ $photo->altText() }}"
                         class="aspect-[4/3] w-full rounded-xl object-cover ring-1 ring-black/5">
                    <div>
                        <x-label for="saved_photo_alt_{{ $photo->id }}" :value="__('Description of photo :number', ['number' => $loop->iteration])" />
                        <x-input id="saved_photo_alt_{{ $photo->id }}" name="saved_photo_alts[{{ $photo->id }}]" type="text" maxlength="150"
                                 class="mt-1 w-full" aria-describedby="photo-alt-help"
                                 :value="old('saved_photo_alts.'.$photo->id, $photo->alt_text)" />
                    </div>
                    <x-label inline for="remove_photo_{{ $photo->id }}">
                        <x-checkbox id="remove_photo_{{ $photo->id }}" name="remove_photos[]" value="{{ $photo->id }}"
                                    :checked="in_array($photo->id, old('remove_photos', []))" />
                        <span>{{ __('Remove photo :number', ['number' => $loop->iteration]) }}</span>
                    </x-label>
                </li>
            @endforeach
        </ul>
        <x-input-error :messages="$errors->get('saved_photo_alts.*')" class="mt-2" />
    @endif

    {{-- One box for each photo they can still add --}}
    @for ($i = 0; $i < App\Modules\Listings\Models\Listing::MAX_PHOTOS - $savedCount; $i++)
        <div class="mt-3 space-y-3 rounded-xl border-2 border-dashed border-brand-300 bg-brand-50 p-4">
            <div>
                <x-label for="photo_{{ $i }}" :value="__('Photo :number', ['number' => $savedCount + $i + 1])" />
                <input id="photo_{{ $i }}" name="photos[{{ $i }}]" type="file" accept="image/jpeg,image/png,image/webp"
                       aria-describedby="photos-help"
                       class="mt-1 block w-full text-base text-gray-900 file:me-3 file:min-h-11 file:rounded-xl file:border-0 file:bg-brand-800 file:px-4 file:font-bold file:text-white hover:file:bg-brand-900">
                <x-input-error :messages="$errors->get('photos.'.$i)" class="mt-2" />
            </div>
            <div>
                <x-label for="photo_alt_{{ $i }}" :value="__('Description of photo :number (optional)', ['number' => $savedCount + $i + 1])" />
                <x-input id="photo_alt_{{ $i }}" name="photo_alts[{{ $i }}]" type="text" maxlength="150"
                         class="mt-1 w-full" aria-describedby="photo-alt-help"
                         :value="old('photo_alts.'.$i)" />
                <x-input-error :messages="$errors->get('photo_alts.'.$i)" class="mt-2" />
            </div>
        </div>
    @endfor

    {{-- If all 3 are used, say how to swap one --}}
    @if ($savedCount >= App\Modules\Listings\Models\Listing::MAX_PHOTOS)
        <p class="mt-3 text-sm text-gray-700">{{ __('This listing has 3 photos. To add a different one, remove a photo and save, then add the new one.') }}</p>
    @endif

    <x-input-error :messages="$errors->get('photos')" class="mt-2" />
    <x-input-error :messages="$errors->get('remove_photos.*')" class="mt-2" />
</fieldset>
</x-form-section>

{{-- The declaration. Only individuals see it; food businesses don't need it. --}}
@if (auth()->user()->role === App\Modules\Accounts\Enums\Role::Individual)
<x-form-section :heading="__('Confirm')" :hint="__('Individuals can only share sealed packs and whole raw produce.')">
    <div class="rounded-xl border-2 border-brand-200 bg-brand-50 p-4">
        <x-label inline for="sealed_declaration">
            <x-checkbox id="sealed_declaration" name="sealed_declaration" value="1" required />
            <span>
                {{ __('I confirm this food is sealed packaged food or whole raw produce (like fruit and vegetables). It is not home-cooked.') }}
            </span>
        </x-label>
        <x-input-error :messages="$errors->get('sealed_declaration')" class="mt-2" />
    </div>
</x-form-section>
@endif
