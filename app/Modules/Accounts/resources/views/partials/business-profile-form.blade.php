{{-- Issue #4: the business details form. It only shows on the profile page for food businesses. --}}
<section>
    {{-- The heading and a short explanation --}}
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Business profile') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('You need to add your food business registration number before you can post listings.') }}
        </p>
    </header>

    {{-- The form. It sends the business details to be saved. --}}
    <form method="post" action="{{ route('business-profile.update') }}" class="mt-6 space-y-6">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf
        {{-- Tells Laravel this form is replacing saved details --}}
        @method('put')

        {{-- The business name box. If they've saved one before, it's filled in already. --}}
        <div>
            <x-input-label for="business_name" :value="__('Business name')" />
            <x-text-input id="business_name" name="business_name" type="text" class="mt-1 block w-full"
                          :value="old('business_name', $user->businessProfile?->business_name)" required autocomplete="organization" />
            <x-input-error class="mt-2" :messages="$errors->get('business_name')" />
        </div>

        {{-- The registration number box --}}
        <div>
            <x-input-label for="food_business_registration_number" :value="__('Food business registration number')" />
            <x-text-input id="food_business_registration_number" name="food_business_registration_number" type="text" class="mt-1 block w-full"
                          :value="old('food_business_registration_number', $user->businessProfile?->food_business_registration_number)" />
            <x-input-error class="mt-2" :messages="$errors->get('food_business_registration_number')" />
        </div>

        {{-- The Save button, and a "Saved." message after saving --}}
        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'business-profile-updated')
                <p class="text-sm text-gray-600" role="status">{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
