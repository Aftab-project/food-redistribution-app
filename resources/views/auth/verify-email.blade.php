{{-- The "please verify your email" page. It came with Laravel Breeze. --}}
<x-guest-layout>
    {{-- A short explanation --}}
    <div class="mb-4 text-sm text-gray-600">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </div>

    {{-- A message after they ask for another link --}}
    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="mt-4 flex items-center justify-between">
        {{-- A button to send another verify link --}}
        <form method="POST" action="{{ route('verification.send') }}">
            {{-- A hidden security token that stops other websites sending this form --}}
            @csrf

            <div>
                <x-primary-button>
                    {{ __('Resend Verification Email') }}
                </x-primary-button>
            </div>
        </form>

        {{-- A button to log out --}}
        <form method="POST" action="{{ route('logout') }}">
            {{-- A hidden security token that stops other websites sending this form --}}
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
