{{-- Issue #8: the "My reservations" page. It only shows the logged-in person's own reservations.
     The pickup address only shows once the donor has confirmed (ListingPolicy::viewAddress). --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="calendar-check" :description="__('Food you\'ve reserved, and where and when to collect it.')">{{ __('My reservations') }}</x-slot>

    <div class="space-y-4">
        @include('reservations::partials.status-messages')

        {{-- Their reservations, newest first --}}
        @forelse ($reservations as $reservation)
            <x-card class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                            <x-icon name="basket" class="h-5 w-5" />
                        </span>
                        <h2 class="pt-1.5 text-xl font-extrabold leading-snug text-gray-900">{{ $reservation->listing->title }}</h2>
                    </div>
                    {{-- The status as a badge with the words in it --}}
                    <x-badge type="status" :value="$reservation->status->value">{{ $reservation->status->label() }}</x-badge>
                </div>

                <dl class="grid grid-cols-1 gap-x-4 gap-y-2 border-t border-gray-100 pt-4 text-base sm:grid-cols-3">
                    <dt class="font-bold text-gray-800">{{ __('Portions') }}</dt>
                    <dd class="text-gray-900 sm:col-span-2">{{ $reservation->portions }}</dd>

                    <dt class="font-bold text-gray-800">{{ __('Pickup') }}</dt>
                    <dd class="text-gray-900 sm:col-span-2">
                        {{ $reservation->listing->pickup_starts_at->format('j F Y, H:i') }} {{ __('to') }} {{ $reservation->listing->pickup_ends_at->format('j F Y, H:i') }}
                    </dd>

                    <dt class="font-bold text-gray-800">{{ __('Pickup address') }}</dt>
                    <dd class="text-gray-900 sm:col-span-2">
                        {{-- The exact address, only once the donor has confirmed --}}
                        @can('viewAddress', $reservation->listing)
                            <span class="inline-flex items-start gap-1 font-bold">
                                <x-icon name="map-pin" class="mt-0.5 h-5 w-5 shrink-0 text-brand-800" />
                                {{ $reservation->listing->pickup_address }}
                            </span>
                        @else
                            {{ $reservation->listing->postcode }} · {{ __('Full address shown once the donor confirms.') }}
                        @endcan
                    </dd>
                </dl>

                {{-- Cancel button, before collection --}}
                @can('cancel', $reservation)
                    <form method="post" action="{{ route('reservations.cancel', $reservation) }}" class="pt-1">
                        @csrf
                        @method('patch')
                        <x-button variant="danger">{{ __('Cancel reservation') }}</x-button>
                    </form>
                @endcan
            </x-card>
        @empty
            <x-empty-state :hint="__('Find food near you, then reserve the portions you need.')">
                {{ __('You haven\'t reserved any food yet.') }}
                <x-slot name="action">
                    <x-button :href="route('search.index')">
                        <x-icon name="search" class="h-5 w-5" />
                        {{ __('Find food') }}
                    </x-button>
                </x-slot>
            </x-empty-state>
        @endforelse
    </div>
</x-app-layout>
