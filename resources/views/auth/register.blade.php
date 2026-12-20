{{-- The sign-up page. It came with Laravel Breeze, and I added the role choice
     and the 18+ box for issue #4. --}}
<x-guest-layout>
    {{-- The page heading --}}
    <x-slot name="heading">{{ __('Register') }}</x-slot>

    {{-- The form. It sends everything to RegisterRequest to be checked. --}}
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Name -->
        <div>
            <x-label for="name" :value="__('Name')" />
            <x-input id="name" class="mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" class="mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div>
            <x-label for="password" :value="__('Password')" />

            <x-input id="password" class="mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div>
            <x-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-input id="password_confirmation" class="mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Account type: only individual or food business. Moderator and admin are given by an admin. -->
        {{-- A fieldset groups the two choices, and the legend is read out as their question --}}
        <fieldset>
            <legend class="block text-base font-bold text-gray-900">{{ __('I am registering as') }}</legend>

            <div class="mt-1">
                {{-- One option for each role a new user can pick. "Individual" is picked to start with. --}}
                @foreach (\App\Modules\Accounts\Enums\Role::selfRegisterable() as $role)
                    <x-label inline for="role_{{ $role->value }}">
                        <x-checkbox type="radio" id="role_{{ $role->value }}" name="role" value="{{ $role->value }}"
                                    :checked="old('role', 'individual') === $role->value" required />
                        <span>{{ $role->label() }}</span>
                    </x-label>
                @endforeach
            </div>

            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </fieldset>

        <!-- 18+ confirmation (required) -->
        <div>
            {{-- The tick box. The form won't send until it's ticked. --}}
            <x-label inline for="age_confirmed">
                <x-checkbox id="age_confirmed" name="age_confirmed" value="1"
                            :checked="(bool) old('age_confirmed')" required />
                <span>{{ __('I confirm I am 18 or over') }}</span>
            </x-label>

            <x-input-error :messages="$errors->get('age_confirmed')" class="mt-2" />
        </div>

        {{-- The Register button, and a link to log in instead --}}
        <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
            <a class="rounded-md font-semibold text-brand-900 underline decoration-2 underline-offset-4" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-button>
                {{ __('Register') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
