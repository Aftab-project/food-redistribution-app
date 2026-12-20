{{-- Issue #8: the "Requests for my food" section on My listings.
     Shows Pending and Confirmed reservations on the donor's listings, with their buttons. --}}
<section aria-labelledby="requests-heading" class="space-y-4">
    <h2 id="requests-heading" class="px-4 sm:px-0 text-lg font-medium text-gray-900">{{ __('Requests for my food') }}</h2>

    @include('reservations::partials.status-messages')

    @forelse ($requests as $reservation)
        <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg space-y-2">
            <h3 class="font-medium text-gray-900">{{ $reservation->listing->title }}</h3>
            <p class="text-sm text-gray-700">
                {{ $reservation->recipient->name }} ·
                {{ trans_choice(':count portion|:count portions', $reservation->portions) }} ·
                {{ $reservation->status->label() }}
            </p>

            <div class="flex flex-wrap items-center gap-4 pt-2">
                {{-- Confirm, while it's Pending --}}
                @can('confirm', $reservation)
                    <form method="post" action="{{ route('reservations.confirm', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-primary-button>{{ __('Confirm') }}</x-primary-button>
                    </form>
                @endcan

                {{-- Mark as collected, once it's Confirmed --}}
                @can('collect', $reservation)
                    <form method="post" action="{{ route('reservations.collect', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-primary-button>{{ __('Mark as collected') }}</x-primary-button>
                    </form>
                @endcan

                {{-- Cancel, before collection --}}
                @can('cancel', $reservation)
                    <form method="post" action="{{ route('reservations.cancel', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-danger-button>{{ __('Cancel') }}</x-danger-button>
                    </form>
                @endcan
            </div>
        </div>
    @empty
        <p class="px-4 sm:px-0 text-sm text-gray-700">{{ __('Nobody has reserved your food yet.') }}</p>
    @endforelse
</section>
