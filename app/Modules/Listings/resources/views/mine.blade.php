{{-- Issue #6: the "My listings" page. It only shows the logged-in person's own listings. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My listings') }}</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- Message after withdrawing a listing --}}
            @if (session('status') === 'listing-withdrawn')
                <p class="px-4 sm:px-0 text-sm text-green-700" role="status">{{ __('Listing withdrawn.') }}</p>
            @endif

            {{-- The "List food" button, if they're allowed to post --}}
            @can('create', App\Modules\Listings\Models\Listing::class)
                <a href="{{ route('listings.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    {{ __('List food') }}
                </a>
            @else
                {{-- A food business without a registration number can't post yet --}}
                @if (auth()->user()->isFoodBusiness())
                    <p class="px-4 sm:px-0 text-sm text-gray-700">
                        {{ __('Add your food business registration number on your') }}
                        <a href="{{ route('profile.edit') }}" class="underline rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('profile') }}</a>
                        {{ __('before you can list food.') }}
                    </p>
                @endif
            @endcan

            {{-- Issue #8: reservations on their food, with confirm / collected / cancel buttons --}}
            @include('reservations::partials.requests-for-my-food')

            <h2 class="px-4 sm:px-0 text-lg font-medium text-gray-900">{{ __('My food') }}</h2>

            {{-- Their listings, newest first --}}
            @forelse ($listings as $listing)
                <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg space-y-2">
                    <h2 class="text-lg font-medium text-gray-900">
                        <a href="{{ route('listings.show', $listing) }}" class="underline rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ $listing->title }}</a>
                    </h2>
                    <p class="text-sm text-gray-700">
                        {{ $listing->status->label() }} ·
                        {{ trans_choice(':count portion left|:count portions left', $listing->portions) }} ·
                        {{ $listing->date_type->label() }} {{ $listing->food_date->format('j F Y') }}
                    </p>

                    {{-- The same warnings as on the listing page --}}
                    @if ($listing->hasUnknownAllergens())
                        @include('listings::partials.unknown-allergens-warning')
                    @endif
                    @if ($listing->isPastBestBefore())
                        @include('listings::partials.best-before-notice')
                    @endif
                </div>
            @empty
                <p class="px-4 sm:px-0 text-sm text-gray-700">{{ __('You haven\'t listed any food yet.') }}</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
