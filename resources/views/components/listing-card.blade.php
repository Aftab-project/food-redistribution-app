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

<x-card {{ $attributes->merge(['class' => 'space-y-4 border-t-8 transition hover:-translate-y-0.5 hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none '.$strip]) }}>
    {{-- Issue #21: the first photo, if the listing has one. The alt text names the food. --}}
    @if ($listing->photos->isNotEmpty())
        <img src="{{ route('listings.photos.show', [$listing, $listing->photos->first()]) }}"
             alt="{{ __('Photo of :title', ['title' => $listing->title]) }}"
             loading="lazy"
             class="aspect-[16/9] w-full rounded-xl object-cover ring-1 ring-black/5">
    @endif

    {{-- A basket icon, then the title, which links to the listing's own page --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                <x-icon name="basket" class="h-5 w-5" />
            </span>
            <h3 class="pt-1.5 text-xl font-extrabold text-gray-900">
                <a href="{{ route('listings.show', $listing) }}" class="text-brand-900 underline decoration-2 underline-offset-4 hover:text-brand-700">{{ $listing->title }}</a>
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

    {{-- Portions left, the date and (in search) the distance --}}
    <div class="flex flex-wrap items-center gap-2">
        <x-badge type="highlight">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</x-badge>
        <x-badge type="date" :value="$listing->date_type->value">{{ $listing->date_type->label() }} {{ $listing->food_date->format('j F Y') }}</x-badge>
        @if ($showDistance)
            <span class="text-base font-semibold text-gray-800">{{ __('About :km km', ['km' => number_format($listing->distance_m / 1000, 1)]) }}</span>
        @endif
    </div>

    {{-- Allergens and diets. Each row starts with words like "Allergens:", so the badges
         don't rely on colour. Unknown allergens already have the red warning above. --}}
    <dl class="space-y-3 border-t border-gray-100 pt-4 text-base">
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
