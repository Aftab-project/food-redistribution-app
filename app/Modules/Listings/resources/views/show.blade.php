{{-- Issue #6: a listing's own page. Anyone logged in can see it (if ListingPolicy::view allows).
     The exact address only shows to the donor, and to a recipient once their reservation is confirmed. --}}
<x-app-layout>
    {{-- The page heading is the listing's title --}}
    <x-slot name="header" icon="basket">{{ $listing->title }}</x-slot>

    <div class="max-w-2xl space-y-6">
        {{-- Message after saving --}}
        @if (session('status') === 'listing-saved')
            <x-alert type="success">{{ __('Listing saved.') }}</x-alert>
        {{-- Issue #12: message after reporting the listing or one of its photos --}}
        @elseif (session('status') === 'report-sent')
            <x-alert type="success">{{ __('Thanks. Your report has been sent to a moderator.') }}</x-alert>
        @endif

        {{-- If it's been withdrawn (only the donor can still see it) --}}
        {{-- Issue #12: if a moderator removed it, say that instead --}}
        @if ($listing->status === App\Modules\Listings\Enums\ListingStatus::Removed)
            <x-alert type="warning">
                <p class="font-bold">{{ __('A moderator removed this listing after it was reported. Other people can\'t see it.') }}</p>
            </x-alert>
        @elseif (! $listing->isActive())
            <x-alert type="warning">
                <p class="font-bold">{{ __('You withdrew this listing. Other people can\'t see it.') }}</p>
            </x-alert>
        @endif

        {{-- The warnings go first so nobody misses them --}}
        @if ($listing->hasUnknownAllergens())
            @include('listings::partials.unknown-allergens-warning')
        @endif
        @if ($listing->isPastBestBefore())
            @include('listings::partials.best-before-notice')
        @endif

        <x-card class="space-y-5">
            {{-- Issue #21: the listing's photos, if it has any --}}
            @if ($listing->photos->isNotEmpty())
                <ul class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    @foreach ($listing->photos as $photo)
                        <li @class(['sm:col-span-3' => $loop->first && $loop->count === 1])>
                            <img src="{{ route('listings.photos.show', [$listing, $photo]) }}"
                                 alt="{{ $photo->altText() }}"
                                 class="aspect-[4/3] w-full rounded-xl object-cover ring-1 ring-black/5">
                            {{-- Issue #12: a link to report this photo, for people who can (not the donor) --}}
                            @can('create', [App\Modules\Moderation\Models\Report::class, $photo])
                                <a href="{{ route('reports.photo', [$listing, $photo]) }}" class="mt-1 inline-flex min-h-11 items-center text-sm font-bold text-brand-900 underline">
                                    {{ __('Report photo') }}<span class="sr-only"> {{ $loop->iteration }}</span>
                                </a>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- Portions left and the date, as badges --}}
            <div class="flex flex-wrap gap-2">
                <x-badge type="highlight">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</x-badge>
                <x-badge type="date" :value="$listing->date_type->value">{{ $listing->date_type->label() }} {{ $listing->food_date->format('j F Y') }}</x-badge>
            </div>

            {{-- The description --}}
            <p class="whitespace-pre-line text-base text-gray-900">{{ $listing->description }}</p>

            {{-- The details, as a list of labels and values --}}
            <dl class="grid grid-cols-1 gap-x-4 gap-y-3 text-base sm:grid-cols-3">
                <dt class="font-bold text-gray-800">{{ __('Portions left') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->portions }}</dd>

                <dt class="font-bold text-gray-800">{{ $listing->date_type->label() }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->food_date->format('j F Y') }}</dd>

                <dt class="font-bold text-gray-800">{{ __('Allergens') }}</dt>
                <dd class="flex flex-wrap gap-2 text-gray-900 sm:col-span-2">
                    {{-- Show the allergen names, or "None of the 14", or "Unknown" --}}
                    @if ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::Contains)
                        @foreach ($listing->allergens as $value)
                            <x-badge type="allergen">{{ App\Support\Allergen::from($value)->label() }}</x-badge>
                        @endforeach
                    @elseif ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::None)
                        {{ __('None of the 14 allergens') }}
                    @else
                        <span class="font-bold text-red-800">{{ __('Unknown') }}</span>
                    @endif
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Dietary tags') }}</dt>
                <dd class="flex flex-wrap gap-2 text-gray-900 sm:col-span-2">
                    @forelse ($listing->dietary_tags ?? [] as $value)
                        <x-badge type="dietary">{{ App\Support\DietaryTag::from($value)->label() }}</x-badge>
                    @empty
                        {{ __('None') }}
                    @endforelse
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Pickup') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">
                    {{ $listing->pickup_starts_at->format('j F Y, H:i') }} {{ __('to') }} {{ $listing->pickup_ends_at->format('j F Y, H:i') }}
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Postcode') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->postcode }}</dd>

                {{-- The exact address. Only people ListingPolicy::viewAddress allows can see it. --}}
                @can('viewAddress', $listing)
                    <dt class="font-bold text-gray-800">{{ __('Pickup address') }}</dt>
                    <dd class="font-bold text-gray-900 sm:col-span-2">{{ $listing->pickup_address }}</dd>
                @else
                    <dt class="font-bold text-gray-800">{{ __('Pickup address') }}</dt>
                    <dd class="text-gray-900 sm:col-span-2">{{ __('Shown once your reservation is confirmed.') }}</dd>
                @endcan
            </dl>

            {{-- Issue #8: the Reserve form, if this person can reserve it (ReservationPolicy::create) --}}
            @can('create', [App\Modules\Reservations\Models\Reservation::class, $listing])
                <div class="border-t border-gray-200 pt-5">
                    @include('reservations::partials.reserve-form')
                </div>
            @endcan

            {{-- Edit and withdraw buttons. Only the donor sees them, while it's still up. --}}
            @can('update', $listing)
                <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-5">
                    <x-button variant="secondary" :href="route('listings.edit', $listing)">
                        {{ __('Edit') }}
                    </x-button>

                    <form method="post" action="{{ route('listings.withdraw', $listing) }}">
                        @csrf
                        @method('patch')
                        <x-button variant="danger">{{ __('Withdraw') }}</x-button>
                    </form>
                </div>
            @endcan

            {{-- Issue #12: report the listing, or block the person who posted it.
                 Only people who aren't the donor see these. --}}
            @if (auth()->user()->can('create', [App\Modules\Moderation\Models\Report::class, $listing]) || auth()->user()->can('create', [App\Modules\Moderation\Models\Block::class, $listing]))
                <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-5">
                    @can('create', [App\Modules\Moderation\Models\Report::class, $listing])
                        <x-button variant="secondary" :href="route('reports.listing', $listing)">{{ __('Report this listing') }}</x-button>
                    @endcan

                    @can('create', [App\Modules\Moderation\Models\Block::class, $listing])
                        <form method="post" action="{{ route('blocks.listing', $listing) }}">
                            @csrf
                            <x-button variant="secondary">{{ __('Block the person who posted this') }}</x-button>
                        </form>
                    @endcan
                </div>
            @endif
        </x-card>
    </div>
</x-app-layout>
