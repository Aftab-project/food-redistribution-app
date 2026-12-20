{{-- Issue #4: the "Download my data" page, part of people's data rights. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Download my data') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-4">
                    {{-- A short explanation of what the download contains --}}
                    <p class="text-sm text-gray-600">
                        {{ __('You can download a copy of the data we hold about your account as a JSON file. It includes your name, email address, role, when you confirmed you are 18 or over, your allergy profile and consent date if you saved one, your listings, your notifications and, for food businesses, your business profile.') }}
                    </p>

                    {{-- The download button. It's a link, so it works with the keyboard too. --}}
                    <a href="{{ route('account.export.download') }}"
                       class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                        {{ __('Download my data') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
