{{-- A listing shown as a card, used on the "Find food" results and on "My listings".
     It shows the title, portions left, the date, allergens and diets as badges,
     and the unknown allergens warning and best-before notice when they apply.
     showDistance: true on the search page, where $listing->distance_m is worked out.
     showStatus: true on "My listings", so donors can see if a listing is withdrawn. --}}
@props(['listing', 'showDistance' => false, 'showStatus' => false])

@php
    // The coloured strip along the top of the card: red if the allergens are unknown,
    // yellow if it's past its best-before date, otherwise green. The warning or notice
    // inside the card always says the same thing in words, so the colour isn't the only signal.
    $strip = match (true) {
        $listing->hasUnknownAllergens() => 'border-red-600',
        $listing->isPastBestBefore() => 'border-yellow-400',
        default => 'border-brand-600',
    };
@endphp

{{-- overflow-hidden keeps the photo inside the card's rounded corners --}}
<x-card {{ $attributes->merge(['class' => 'space-y-4 overflow-hidden border-t-8 transition-shadow hover:shadow-md motion-reduce:transition-none '.$strip]) }}>
    {{-- Issue #21: the first photo, if the listing has one. The alt text names the food.
         It goes right to the card's edges (the minus margins undo the card's padding). --}}
    @if ($listing->photos->isNotEmpty())
        <div class="relative -mx-5 -mt-5 sm:-mx-6 sm:-mt-6">
            <img src="{{ route('listings.photos.show', [$listing, $listing->photos->first()]) }}"
                 alt="{{ $listing->photos->first()->altText() }}"
                 loading="lazy"
                 class="aspect-[16/9] w-full bg-brand-50 object-cover">
            {{-- If there's more than one photo, say how many on the photo --}}
            @if ($listing->photos->count() > 1)
                <span class="absolute bottom-3 end-3 rounded-full bg-white/95 px-3 py-1 text-sm font-bold text-gray-900 shadow-sm">
                    {{ __(':count photos', ['count' => $listing->photos->count()]) }}
                </span>
            @endif
        </div>
    @endif

    {{-- The title, which links to the listing's own page, and the status on "My listings".
         With no photo, a basket icon sits next to the title instead. --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            @if ($listing->photos->isEmpty())
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                    <x-icon name="basket" class="h-5 w-5" />
                </span>
            @endif
            <h3 @class(['text-xl font-extrabold leading-snug text-gray-900', 'pt-1.5' => $listing->photos->isEmpty()])>
                <a href="{{ route('listings.show', $listing) }}" class="rounded text-brand-900 underline decoration-brand-300 decoration-2 underline-offset-4 transition-colors hover:decoration-brand-800 motion-reduce:transition-none">{{ $listing->title }}</a>
            </h3>
        </div>

        @if ($showStatus)
            <x-badge type="status" :value="$listing->status->value">{{ $listing->status->label() }}</x-badge>
        @endif
    </div>

    {{-- The warnings go first so nobody misses them --}}
    @if ($listing->hasUnknownAllergens())
        @include('listings::partials.unknown-allergens-warning')
    @endif
    @if ($listing->isPastBestBefore())
        @include('listings::partials.best-before-notice')
    @endif

    {{-- The "food label": portions left, the date and (in search) the distance, in a dashed box
         that looks a bit like the label on a pack of food --}}
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-xl border-2 border-dashed border-accent-300 bg-accent-50/60 px-4 py-3">
        <p class="text-lg font-extrabold text-accent-900">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</p>
        <x-badge type="date" :value="$listing->date_type->value">{{ $listing->date_type->label() }} {{ $listing->food_date->format('j F Y') }}</x-badge>
        @if ($showDistance)
            <span class="inline-flex items-center gap-1 text-base font-semibold text-gray-800">
                <x-icon name="map-pin" class="h-4 w-4" />
                {{ __('About :km km', ['km' => number_format($listing->distance_m / 1000, 1)]) }}
            </span>
        @endif
    </div>

    {{-- Allergens and diets. Each row starts with words like "Allergens:", so the badges
         don't rely on colour. Unknown allergens already have the red warning above. --}}
    <dl class="space-y-3 text-base">
        <div class="flex flex-wrap items-center gap-2">
            <dt class="font-bold text-gray-800">{{ __('Allergens') }}:</dt>
            <dd class="flex flex-wrap gap-2">
                @if ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::Contains)
                    @foreach ($listing->allergens as $value)
                        <x-badge type="allergen">{{ App\Support\Allergen::from($value)->label() }}</x-badge>
                    @endforeach
                @elseif ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::None)
                    <span class="text-gray-800">{{ __('None of the 14 allergens') }}</span>
                @else
                    <span class="font-bold text-red-800">{{ __('Unknown') }}</span>
                @endif
            </dd>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <dt class="font-bold text-gray-800">{{ __('Diet') }}:</dt>
            <dd class="flex flex-wrap gap-2">
                @forelse ($listing->dietary_tags ?? [] as $value)
                    <x-badge type="dietary">{{ App\Support\DietaryTag::from($value)->label() }}</x-badge>
                @empty
                    <span class="text-gray-800">{{ __('None') }}</span>
                @endforelse
            </dd>
        </div>

        {{-- Where and when to pick it up. Only the postcode area, never the exact address. --}}
        <div class="flex flex-wrap items-center gap-2">
            <dt class="font-bold text-gray-800">{{ __('Pickup') }}:</dt>
            <dd class="text-gray-800">
                {{ $listing->postcode }} ·
                {{ $listing->pickup_starts_at->format('j M, H:i') }} {{ __('to') }} {{ $listing->pickup_ends_at->format('j M, H:i') }}
            </dd>
        </div>
    </dl>

    {{-- Anything extra the page wants to add at the bottom --}}
    {{ $slot }}
</x-card>
