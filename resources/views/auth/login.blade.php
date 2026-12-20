{{-- The login page. It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- The page heading --}}
    <x-slot name="heading">{{ __('Log in') }}</x-slot>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    {{-- The form. It sends the email and password to be checked. --}}
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Email Address -->
        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" class="mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-label for="password" :value="__('Password')" />

            <x-input id="password" class="mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
        <x-label inline for="remember_me">
            <x-checkbox id="remember_me" name="remember" />
            <span>{{ __('Remember me') }}</span>
        </x-label>

        {{-- The Log in button, and the "forgot your password" link (if that page exists) --}}
        <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
            @if (Route::has('password.request'))
                <a class="rounded-md font-semibold text-brand-900 underline decoration-2 underline-offset-4" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-button>
                {{ __('Log in') }}
            </x-button>
        </div>

        {{-- A link to sign up instead --}}
        @if (Route::has('register'))
            <p class="border-t border-gray-200 pt-4 text-base text-gray-800">
                {{ __('New here?') }}
                <a href="{{ route('register') }}" class="rounded-md font-bold text-brand-900 underline decoration-2 underline-offset-4">{{ __('Register') }}</a>
            </p>
        @endif
    </form>
</x-guest-layout>
