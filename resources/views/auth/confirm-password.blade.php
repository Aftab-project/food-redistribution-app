{{-- The "confirm your password" page. People see it before doing something sensitive.
     It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- A short explanation --}}
    <div class="mb-4 text-sm text-gray-600">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </div>

    {{-- The form. It sends the password to be checked. --}}
    <form method="POST" action="{{ route('password.confirm') }}">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Password -->
        <div>
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- The Confirm button --}}
        <div class="flex justify-end mt-4">
            <x-primary-button>
                {{ __('Confirm') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
