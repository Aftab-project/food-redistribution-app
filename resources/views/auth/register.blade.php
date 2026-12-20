{{-- The sign-up page. It came with Laravel Breeze, and I added the role choice
     and the 18+ box for issue #4. --}}
<x-guest-layout>
    {{-- The form. It sends everything to RegisterRequest to be checked. --}}
    <form method="POST" action="{{ route('register') }}">
        {{-- A hidden security token that stops other websites sending this form --}}
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- Account type: only individual or food business. Moderator and admin are given by an admin. -->
        {{-- A fieldset groups the two choices, and the legend is read out as their question --}}
        <fieldset class="mt-4">
            <legend class="block font-medium text-sm text-gray-700">{{ __('I am registering as') }}</legend>

            <div class="mt-2 space-y-2">
                {{-- One option for each role a new user can pick. "Individual" is picked to start with. --}}
                @foreach (\App\Modules\Accounts\Enums\Role::selfRegisterable() as $role)
                    <label for="role_{{ $role->value }}" class="flex items-center">
                        <input id="role_{{ $role->value }}" type="radio" name="role" value="{{ $role->value }}"
                               class="border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                               @checked(old('role', 'individual') === $role->value) required>
                        <span class="ms-2 text-sm text-gray-700">{{ $role->label() }}</span>
                    </label>
                @endforeach
            </div>

            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </fieldset>

        <!-- 18+ confirmation (required) -->
        <div class="mt-4">
            {{-- The tick box. The form won't send until it's ticked. --}}
            <label for="age_confirmed" class="flex items-start">
                <input id="age_confirmed" type="checkbox" name="age_confirmed" value="1"
                       class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                       @checked(old('age_confirmed')) required>
                <span class="ms-2 text-sm text-gray-700">{{ __('I confirm I am 18 or over') }}</span>
            </label>

            <x-input-error :messages="$errors->get('age_confirmed')" class="mt-2" />
        </div>

        {{-- A link to log in instead, and the Register button --}}
        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
