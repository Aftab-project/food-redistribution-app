{{-- Issue #6: the "My listings" page. It only shows the logged-in person's own listings. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="package">{{ __('My listings') }}</x-slot>

    <div class="space-y-8">
        {{-- Message after withdrawing a listing --}}
        @if (session('status') === 'listing-withdrawn')
            <x-alert type="success">{{ __('Listing withdrawn.') }}</x-alert>
        @endif

        {{-- The "List food" button, if they're allowed to post --}}
        @can('create', App\Modules\Listings\Models\Listing::class)
            <x-button :href="route('listings.create')">{{ __('List food') }}</x-button>
        @else
            {{-- A food business without a registration number can't post yet --}}
            @if (auth()->user()->isFoodBusiness())
                <x-alert type="warning">
                    <p>
                        {{ __('Add your food business registration number on your') }}
                        <a href="{{ route('profile.edit') }}" class="rounded-md font-bold underline decoration-2 underline-offset-4">{{ __('profile') }}</a>
                        {{ __('before you can list food.') }}
                    </p>
                </x-alert>
            @endif
        @endcan

        {{-- Issue #8: reservations on their food, with confirm / collected / cancel buttons --}}
        @include('reservations::partials.requests-for-my-food')

        <section aria-labelledby="my-food-heading" class="space-y-4">
            <h2 id="my-food-heading" class="text-2xl font-extrabold text-gray-900">{{ __('My food') }}</h2>

            {{-- Their listings, newest first, as cards. The same warnings as on the listing page are in each card. --}}
            @forelse ($listings as $listing)
                <x-listing-card :listing="$listing" show-status />
            @empty
                <x-empty-state>{{ __('You haven\'t listed any food yet.') }}</x-empty-state>
            @endforelse
        </section>
    </div>
</x-app-layout>
