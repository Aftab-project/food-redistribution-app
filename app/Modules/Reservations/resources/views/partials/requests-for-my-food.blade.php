{{-- Issue #8: the "Requests for my food" section on My listings.
     Shows Pending and Confirmed reservations on the donor's listings, with their buttons. --}}
<section aria-labelledby="requests-heading" class="space-y-4">
    <h2 id="requests-heading" class="text-2xl font-extrabold text-gray-900">{{ __('Requests for my food') }}</h2>

    @include('reservations::partials.status-messages')

    @forelse ($requests as $reservation)
        <x-card class="space-y-3">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h3 class="text-xl font-extrabold text-gray-900">{{ $reservation->listing->title }}</h3>
                {{-- The status as a badge with the words in it --}}
                <x-badge type="status" :value="$reservation->status->value">{{ $reservation->status->label() }}</x-badge>
            </div>
            <p class="flex items-center gap-2 text-base text-gray-800">
                <x-icon name="user" class="h-5 w-5 shrink-0 text-brand-800" />
                {{ $reservation->recipient->name }} ·
                {{ trans_choice(':count portion|:count portions', $reservation->portions) }}
            </p>

            <div class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4">
                {{-- Confirm, while it's Pending --}}
                @can('confirm', $reservation)
                    <form method="post" action="{{ route('reservations.confirm', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-button>{{ __('Confirm') }}</x-button>
                    </form>
                @endcan

                {{-- Mark as collected, once it's Confirmed --}}
                @can('collect', $reservation)
                    <form method="post" action="{{ route('reservations.collect', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-button>{{ __('Mark as collected') }}</x-button>
                    </form>
                @endcan

                {{-- Cancel, before collection --}}
                @can('cancel', $reservation)
                    <form method="post" action="{{ route('reservations.cancel', $reservation) }}">
                        @csrf
                        @method('patch')
                        <x-button variant="danger">{{ __('Cancel') }}</x-button>
                    </form>
                @endcan

                {{-- Issue #12: block the person who reserved it. This doesn't cancel the reservation. --}}
                @can('create', [App\Modules\Moderation\Models\Block::class, $reservation])
                    <form method="post" action="{{ route('blocks.reservation', $reservation) }}">
                        @csrf
                        <x-button variant="secondary">{{ __('Block') }}<span class="sr-only"> {{ $reservation->recipient->name }}</span></x-button>
                    </form>
                @endcan
            </div>
        </x-card>
    @empty
        <x-empty-state compact>{{ __('Nobody has reserved your food yet.') }}</x-empty-state>
    @endforelse
</section>
