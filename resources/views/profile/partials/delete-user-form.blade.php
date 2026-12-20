{{-- The "Delete my account" part of the profile page. It came with Laravel Breeze. --}}
<section class="space-y-6">
    {{-- The heading and a warning --}}
    <header>
        <h2 class="text-xl font-extrabold text-gray-900">
            {{ __('Delete my account') }}
        </h2>

        <p class="mt-1 text-base text-gray-800">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    {{-- This button doesn't delete anything yet. It opens a pop-up asking them to confirm. --}}
    <x-button variant="danger"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete my account') }}</x-button>

    {{-- The pop-up. If they typed the wrong password, it opens again to show the error. --}}
    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            {{-- A hidden security token that stops other websites sending this form --}}
            @csrf
            {{-- Tells Laravel this form is deleting something --}}
            @method('delete')

            <h2 class="text-xl font-extrabold text-gray-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-base text-gray-800">
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </p>

            {{-- The password box. Its label is hidden, but screen readers still read it. --}}
            <div class="mt-6">
                <x-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 w-full sm:w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            {{-- Cancel closes the pop-up. The red button deletes the account. --}}
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <x-button variant="secondary" type="button" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-button>

                <x-button variant="danger">
                    {{ __('Delete my account') }}
                </x-button>
            </div>
        </form>
    </x-modal>
</section>
