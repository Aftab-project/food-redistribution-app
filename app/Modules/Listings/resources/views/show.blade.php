{{-- Issue #6: a listing's own page. Anyone logged in can see it (if ListingPolicy::view allows).
     The exact address only shows to the donor for now. --}}
<x-app-layout>
    {{-- The page heading is the listing's title --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ $listing->title }}</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-4">

                    {{-- Message after saving --}}
                    @if (session('status') === 'listing-saved')
                        <p class="text-sm text-green-700" role="status">{{ __('Listing saved.') }}</p>
                    @endif

                    {{-- If it's been withdrawn (only the donor can still see it) --}}
                    @unless ($listing->isActive())
                        <p class="text-sm font-semibold text-gray-800">{{ __('You withdrew this listing. Other people can\'t see it.') }}</p>
                    @endunless

                    {{-- The warnings go first so nobody misses them --}}
                    @if ($listing->hasUnknownAllergens())
                        @include('listings::partials.unknown-allergens-warning')
                    @endif
                    @if ($listing->isPastBestBefore())
                        @include('listings::partials.best-before-notice')
                    @endif

                    {{-- The description --}}
                    <p class="text-gray-800 whitespace-pre-line">{{ $listing->description }}</p>

                    {{-- The details, as a list of labels and values --}}
                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-2 text-sm">
                        <dt class="font-medium text-gray-700">{{ __('Portions left') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $listing->portions }}</dd>

                        <dt class="font-medium text-gray-700">{{ $listing->date_type->label() }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $listing->food_date->format('j F Y') }}</dd>

                        <dt class="font-medium text-gray-700">{{ __('Allergens') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">
                            {{-- Show the allergen names, or "None of the 14", or "Unknown" --}}
                            @if ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::Contains)
                                {{ collect($listing->allergens)->map(fn ($value) => App\Support\Allergen::from($value)->label())->join(', ') }}
                            @elseif ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::None)
                                {{ __('None of the 14 allergens') }}
                            @else
                                {{ __('Unknown') }}
                            @endif
                        </dd>

                        <dt class="font-medium text-gray-700">{{ __('Dietary tags') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">
                            {{ collect($listing->dietary_tags)->map(fn ($value) => App\Support\DietaryTag::from($value)->label())->join(', ') ?: __('None') }}
                        </dd>

                        <dt class="font-medium text-gray-700">{{ __('Pickup') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">
                            {{ $listing->pickup_starts_at->format('j F Y, H:i') }} {{ __('to') }} {{ $listing->pickup_ends_at->format('j F Y, H:i') }}
                        </dd>

                        <dt class="font-medium text-gray-700">{{ __('Postcode') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $listing->postcode }}</dd>

                        {{-- The exact address. Only the donor sees it (ListingPolicy::viewAddress). --}}
                        @can('viewAddress', $listing)
                            <dt class="font-medium text-gray-700">{{ __('Pickup address') }}</dt>
                            <dd class="sm:col-span-2 text-gray-900">{{ $listing->pickup_address }}</dd>
                        @else
                            <dt class="font-medium text-gray-700">{{ __('Pickup address') }}</dt>
                            <dd class="sm:col-span-2 text-gray-900">{{ __('Shown once your reservation is confirmed.') }}</dd>
                        @endcan
                    </dl>

                    {{-- Issue #8: the Reserve form, if this person can reserve it (ReservationPolicy::create) --}}
                    @can('create', [App\Modules\Reservations\Models\Reservation::class, $listing])
                        @include('reservations::partials.reserve-form')
                    @endcan

                    {{-- Edit and withdraw buttons. Only the donor sees them, while it's still up. --}}
                    @can('update', $listing)
                        <div class="flex items-center gap-4 pt-2">
                            <a href="{{ route('listings.edit', $listing) }}"
                               class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                {{ __('Edit') }}
                            </a>

                            <form method="post" action="{{ route('listings.withdraw', $listing) }}">
                                @csrf
                                @method('patch')
                                <x-danger-button>{{ __('Withdraw') }}</x-danger-button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
