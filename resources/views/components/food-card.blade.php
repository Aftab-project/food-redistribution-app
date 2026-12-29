{{-- A listing as a card in the "Find food" grid. From top to bottom: the first photo (or a
     drawing of a crate of food if there's no photo), the title, a one-line description,
     portions left with the date and distance, the warning and allergen and diet badges,
     the pickup time, and the "View details" and "Reserve" buttons.
     showDistance: true after a search, where $listing->distance_m is worked out.
     The exact address is never shown here, only the postcode. --}}
@props(['listing', 'showDistance' => false])

@use('App\Modules\Listings\Enums\AllergenStatus')
@use('App\Support\Allergen')
@use('App\Support\DietaryTag')

@php
    // The allergen and diet badges, allergens first because they matter most for safety.
    $badges = collect($listing->allergen_status === AllergenStatus::Contains ? $listing->allergens : [])
        ->map(fn ($value) => ['type' => 'allergen', 'label' => Allergen::from($value)->label()])
        ->concat(collect($listing->dietary_tags ?? [])->map(fn ($value) => ['type' => 'dietary', 'label' => DietaryTag::from($value)->label()]));

    // Only 3 badges fit on one line on a phone. The rest are counted in a "+2 more" badge,
    // and the listing page shows them all.
    $shown = $badges->take(3);
    $hidden = $badges->slice(3);

    // Their own listing can't be reserved, so it gets no Reserve button.
    $isOwn = $listing->isOwnedBy(auth()->user());
@endphp

{{-- The whole card is an <article> with the title as its heading, so screen reader users can
     jump from card to card. overflow-hidden keeps the photo inside the rounded corners. --}}
<article {{ $attributes->merge(['class' => 'flex h-full flex-col overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200']) }}
         aria-labelledby="listing-{{ $listing->id }}-title">

    {{-- The picture: always the same shape (4 by 3), so the cards line up in the grid --}}
    @if ($listing->photos->isNotEmpty())
        <img src="{{ route('listings.photos.show', [$listing, $listing->photos->first()]) }}"
             alt="{{ $listing->photos->first()->altText() }}"
             loading="lazy"
             class="aspect-[4/3] w-full bg-brand-50 object-cover">
    @else
        {{-- No photo: a crate of fruit, veg and bread in the brand colours.
             Decoration only (aria-hidden), because the title says what the food is. --}}
        <svg aria-hidden="true" class="aspect-[4/3] w-full" viewBox="0 0 320 240" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
            {{-- The pale green background with two soft circles --}}
            <rect width="320" height="240" fill="#f0fdf4" />
            <circle cx="64" cy="52" r="74" fill="#dcfce7" />
            <circle cx="276" cy="200" r="90" fill="#dcfce7" />
            {{-- A loaf of bread leaning at the back --}}
            <g transform="rotate(-18 214 104)">
                <rect x="168" y="84" width="104" height="40" rx="20" fill="#f59e0b" />
                <path d="M190 92 l10 24 M214 90 l10 24 M238 90 l10 24" stroke="#b45309" stroke-width="5" stroke-linecap="round" />
            </g>
            {{-- Leafy greens --}}
            <path d="M104 132 C88 92 100 64 124 58 C128 84 122 110 112 132 Z" fill="#4ade80" stroke="#166534" stroke-width="3" />
            <path d="M120 132 C126 96 146 78 170 80 C162 104 146 122 128 134 Z" fill="#22c55e" stroke="#166534" stroke-width="3" />
            {{-- A green apple with a leaf --}}
            <circle cx="150" cy="124" r="26" fill="#16a34a" />
            <path d="M150 100 v-10" stroke="#14532d" stroke-width="4" stroke-linecap="round" />
            <path d="M152 94 c8 -10 20 -8 24 -4 c-8 8 -18 8 -24 4 Z" fill="#4ade80" />
            {{-- An orange --}}
            <circle cx="196" cy="128" r="22" fill="#fbbf24" />
            <circle cx="203" cy="121" r="3" fill="#b45309" />
            {{-- The wooden crate at the front, with its slats and handle holes --}}
            <rect x="72" y="134" width="176" height="70" rx="8" fill="#d97706" />
            <rect x="72" y="134" width="176" height="14" rx="6" fill="#b45309" />
            <path d="M72 170 H248" stroke="#b45309" stroke-width="4" />
            <rect x="96" y="178" width="28" height="9" rx="4.5" fill="#92400e" />
            <rect x="196" y="178" width="28" height="9" rx="4.5" fill="#92400e" />
        </svg>
    @endif

    <div class="flex flex-1 flex-col gap-3 p-5">
        {{-- The title and a one-line description, cut off with "…" if it's too long.
             The full description is on the listing page. --}}
        <div>
            <h3 id="listing-{{ $listing->id }}-title" class="text-lg font-extrabold leading-snug text-gray-900">{{ $listing->title }}</h3>
            <p class="mt-1 truncate text-base text-gray-700">{{ $listing->description }}</p>
        </div>

        {{-- One row: portions left, the date badge and (after a search) the distance --}}
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <span class="text-base font-extrabold text-accent-900">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</span>
            <x-badge type="date" :value="$listing->date_type->value">{{ $listing->date_type->label() }} {{ $listing->food_date->format('j M') }}</x-badge>
            @if ($showDistance)
                <span class="inline-flex items-center gap-1 text-base font-semibold text-gray-800">
                    <x-icon name="map-pin" class="h-4 w-4" />
                    {{ __('About :km km', ['km' => number_format($listing->distance_m / 1000, 1)]) }}
                </span>
            @endif
        </div>

        {{-- The warnings and the allergen and diet badges, on one line. The warnings always show
             and come first, so nobody misses them. --}}
        <ul class="flex flex-wrap gap-2" aria-label="{{ __('Allergens and diet') }}">
            @if ($listing->hasUnknownAllergens())
                {{-- Red, with the word "Warning" for screen readers, so the colour isn't the only signal --}}
                <li>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-red-700 px-3 py-1 text-sm font-bold text-white">
                        <x-icon name="alert" class="h-3.5 w-3.5" />
                        <span class="sr-only">{{ __('Warning: allergens unknown') }}</span>
                        <span aria-hidden="true">{{ __('Allergens unknown') }}</span>
                    </span>
                </li>
            @endif
            @if ($listing->isPastBestBefore())
                <li><x-badge type="highlight">{{ __('Past its best-before date') }}</x-badge></li>
            @endif
            @if ($listing->allergen_status === AllergenStatus::None)
                <li><x-badge type="neutral">{{ __('None of the 14 allergens') }}</x-badge></li>
            @endif
            @foreach ($shown as $badge)
                <li><x-badge :type="$badge['type']">{{ $badge['label'] }}</x-badge></li>
            @endforeach
            @if ($hidden->isNotEmpty())
                {{-- Screen readers hear every hidden badge by name, sighted users see the count --}}
                <li>
                    <x-badge type="neutral">
                        <span aria-hidden="true">+{{ $hidden->count() }} {{ __('more') }}</span>
                        <span class="sr-only">{{ __('Also:') }} {{ $hidden->pluck('label')->join(', ') }}</span>
                    </x-badge>
                </li>
            @endif
        </ul>

        {{-- When and where to pick it up. Only the postcode, never the exact address. --}}
        <p class="text-sm text-gray-700">
            <span class="font-bold text-gray-800">{{ __('Pickup') }}:</span>
            {{ $listing->pickupWindowLabel() }}, {{ $listing->postcode }}
        </p>

        {{-- The buttons sit at the bottom of the card, so they line up across a row.
             The hidden words make each link make sense on its own to screen reader users. --}}
        <div class="mt-auto flex gap-2 pt-2">
            <x-button :href="route('listings.show', $listing)" class="flex-1">
                {{ __('View details') }}<span class="sr-only">: {{ $listing->title }}</span>
            </x-button>
            @unless ($isOwn)
                {{-- Goes straight to the Reserve panel on the listing page --}}
                <x-button variant="secondary" :href="route('listings.show', $listing).'#reserve'" class="flex-1">
                    {{ __('Reserve') }}<span class="sr-only">: {{ $listing->title }}</span>
                </x-button>
            @endunless
        </div>
    </div>
</article>
