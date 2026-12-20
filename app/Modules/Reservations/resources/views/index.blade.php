{{-- Issue #8: the "My reservations" page. It only shows the logged-in person's own reservations.
     The pickup address only shows once the donor has confirmed (ListingPolicy::viewAddress). --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My reservations') }}</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @include('reservations::partials.status-messages')

            {{-- Their reservations, newest first --}}
            @forelse ($reservations as $reservation)
                <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg space-y-2">
                    <h2 class="text-lg font-medium text-gray-900">{{ $reservation->listing->title }}</h2>

                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-x-4 gap-y-1 text-sm">
                        <dt class="font-medium text-gray-700">{{ __('Status') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $reservation->status->label() }}</dd>

                        <dt class="font-medium text-gray-700">{{ __('Portions') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">{{ $reservation->portions }}</dd>

                        <dt class="font-medium text-gray-700">{{ __('Pickup') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">
                            {{ $reservation->listing->pickup_starts_at->format('j F Y, H:i') }} {{ __('to') }} {{ $reservation->listing->pickup_ends_at->format('j F Y, H:i') }}
                        </dd>

                        <dt class="font-medium text-gray-700">{{ __('Pickup address') }}</dt>
                        <dd class="sm:col-span-2 text-gray-900">
                            {{-- The exact address, only once the donor has confirmed --}}
                            @can('viewAddress', $reservation->listing)
                                {{ $reservation->listing->pickup_address }}
                            @else
                                {{ $reservation->listing->postcode }} · {{ __('Full address shown once the donor confirms.') }}
                            @endcan
                        </dd>
                    </dl>

                    {{-- Cancel button, before collection --}}
                    @can('cancel', $reservation)
                        <form method="post" action="{{ route('reservations.cancel', $reservation) }}" class="pt-2">
                            @csrf
                            @method('patch')
                            <x-danger-button>{{ __('Cancel reservation') }}</x-danger-button>
                        </form>
                    @endcan
                </div>
            @empty
                <p class="px-4 sm:px-0 text-sm text-gray-700">
                    {{ __('You haven\'t reserved any food yet.') }}
                    <a href="{{ route('search.index') }}" class="underline rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Find food') }}</a>
                </p>
            @endforelse
        </div>
    </div>
</x-app-layout>
