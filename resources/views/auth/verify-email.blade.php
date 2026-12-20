{{-- The "please verify your email" page. It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- The page heading --}}
    <x-slot name="heading">{{ __('Check your email') }}</x-slot>

    {{-- A short explanation --}}
    <p class="mb-4 text-base text-gray-800">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    {{-- A message after they ask for another link --}}
    @if (session('status') == 'verification-link-sent')
        <x-alert type="success" class="mb-4">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </x-alert>
    @endif

    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        {{-- A button to send another verify link --}}
        <form method="POST" action="{{ route('verification.send') }}">
            {{-- A hidden security token that stops other websites sending this form --}}
            @csrf

            <div>
                <x-button>
                    {{ __('Resend Verification Email') }}
                </x-button>
            </div>
        </form>

        {{-- A button to log out --}}
        <form method="POST" action="{{ route('logout') }}">
            {{-- A hidden security token that stops other websites sending this form --}}
            @csrf

            <button type="submit" class="min-h-11 rounded-md font-semibold text-brand-900 underline decoration-2 underline-offset-4">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
