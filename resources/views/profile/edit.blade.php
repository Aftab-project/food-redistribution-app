{{-- The profile page. It came with Laravel Breeze, and I added the business details
     and "Download my data" boxes for issue #4. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Name and email --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            {{-- Issue #4: business details. Only food businesses see this box. --}}
            @can('updateBusinessProfile', $user)
                {{-- Change password --}}
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        @include('accounts::partials.business-profile-form')
                    </div>
                </div>
            @endcan

            {{-- Issue #4: a link to the "Download my data" page --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            {{-- Delete account --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <h2 class="text-lg font-medium text-gray-900">{{ __('Download my data') }}</h2>
                    <p class="mt-1 text-sm text-gray-600">{{ __('Get a copy of the data we hold about your account.') }}</p>
                    <a href="{{ route('account.export') }}" class="mt-4 inline-block underline text-sm text-gray-700 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">{{ __('Go to Download my data') }}</a>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
