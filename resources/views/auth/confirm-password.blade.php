{{-- The "confirm your password" page. People see it before doing something sensitive.
     It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- The page heading --}}
    <x-slot name="heading">{{ __('Confirm your password') }}</x-slot>

    {{-- A short explanation --}}
    <p class="mb-4 text-base text-gray-800">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    {{-- The form. It sends the password to be checked. --}}
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Password -->
        <div>
            <x-label for="password" :value="__('Password')" />

            <x-input id="password" class="mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        {{-- The Confirm button --}}
        <div class="flex justify-end">
            <x-button>
                {{ __('Confirm') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
