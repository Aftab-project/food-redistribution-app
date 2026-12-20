{{-- The "forgot your password" page. It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- The page heading --}}
    <x-slot name="heading">{{ __('Forgot your password?') }}</x-slot>

    {{-- A short explanation --}}
    <p class="mb-4 text-base text-gray-800">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- The form. It sends their email address so a reset link can be emailed. --}}
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Email Address -->
        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" class="mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        {{-- The send button --}}
        <div class="flex justify-end">
            <x-button>
                {{ __('Email Password Reset Link') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
