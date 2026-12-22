{{-- The profile page. It came with Laravel Breeze, and I added the business details
     and "Download my data" boxes for issue #4. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="user">{{ __('Profile') }}</x-slot>

    <div class="max-w-2xl space-y-6">
        {{-- Name and email --}}
        <x-card>
            @include('profile.partials.update-profile-information-form')
        </x-card>

        {{-- Issue #4: business details. Only food businesses see this box. --}}
        @can('updateBusinessProfile', $user)
            <x-card>
                @include('accounts::partials.business-profile-form')
            </x-card>
        @endcan

        {{-- Change password --}}
        <x-card>
            @include('profile.partials.update-password-form')
        </x-card>

        {{-- Issue #4: a link to the "Download my data" page --}}
        <x-card>
            <h2 class="text-xl font-extrabold text-gray-900">{{ __('Download my data') }}</h2>
            <p class="mt-1 text-base text-gray-800">{{ __('Get a copy of the data we hold about your account.') }}</p>
            <x-button variant="secondary" :href="route('account.export')" class="mt-4">
                <x-icon name="download" class="h-5 w-5" />
                {{ __('Go to Download my data') }}
            </x-button>
        </x-card>

        {{-- Delete account. The red border marks it as the part of the page that deletes things;
             the heading and button say so in words too. --}}
        <x-card class="border-2 border-red-200">
            @include('profile.partials.delete-user-form')
        </x-card>
    </div>
</x-app-layout>
