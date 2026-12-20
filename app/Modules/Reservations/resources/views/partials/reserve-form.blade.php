{{-- Issue #8: the "Reserve" form on a listing's page.
     Only shown if ReservationPolicy::create allows it. --}}
<form method="post" action="{{ route('reservations.store', $listing) }}" class="pt-2 space-y-2">
    @csrf

    <div>
        <x-input-label for="portions" :value="__('How many portions?')" />
        <x-text-input id="portions" name="portions" type="number" min="1" max="{{ $listing->portions }}"
                      class="mt-1 block w-32" :value="old('portions', 1)" required
                      aria-describedby="portions-help" />
        <p id="portions-help" class="mt-1 text-sm text-gray-700">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('portions')" />
    </div>

    <x-primary-button>{{ __('Reserve') }}</x-primary-button>
</form>
