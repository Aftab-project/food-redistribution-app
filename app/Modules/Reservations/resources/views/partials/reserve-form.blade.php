{{-- Issue #8: the "Reserve" form on a listing's page.
     Only shown if ReservationPolicy::create allows it. --}}
<form method="post" action="{{ route('reservations.store', $listing) }}" class="space-y-4">
    @csrf

    <div>
        <x-label for="portions" :value="__('How many portions?')" />
        <x-input id="portions" name="portions" type="number" min="1" max="{{ $listing->portions }}"
                 class="mt-1 w-32" :value="old('portions', 1)" required
                 aria-describedby="portions-help" />
        <p id="portions-help" class="mt-1 text-sm text-gray-700">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('portions')" />
    </div>

    <x-button class="w-full sm:w-auto">{{ __('Reserve') }}</x-button>
</form>
