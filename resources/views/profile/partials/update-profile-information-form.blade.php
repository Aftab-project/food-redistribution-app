{{-- The "name and email" part of the profile page. It came with Laravel Breeze. --}}
<section>
    <header>
        <h2 class="text-xl font-extrabold text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-base text-gray-800">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    {{-- A separate hidden form for sending another verify email link --}}
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    {{-- The main form. It sends the name and email to be saved. --}}
    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-6">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf
        {{-- Tells Laravel this form is changing something that already exists --}}
        @method('patch')

        {{-- The name box --}}
        <div>
            <x-label for="name" :value="__('Name')" />
            <x-input id="name" name="name" type="text" class="mt-1 w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        {{-- The email box --}}
        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" name="email" type="email" class="mt-1 w-full" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            {{-- If their email isn't verified, say so and offer to send the link again --}}
            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="mt-2 text-base text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="rounded-md font-semibold text-brand-900 underline decoration-2 underline-offset-4">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p role="status" class="mt-2 text-base font-bold text-brand-800">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        {{-- The Save button, and a "Saved." message that disappears after 2 seconds --}}
        <div class="flex items-center gap-4">
            <x-button>{{ __('Save') }}</x-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    role="status"
                    class="text-base font-bold text-brand-800"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
