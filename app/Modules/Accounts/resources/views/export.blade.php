{{-- Issue #4: the "Download my data" page, part of people's data rights. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="download">{{ __('Download my data') }}</x-slot>

    <x-card class="max-w-2xl space-y-4">
        {{-- A short explanation of what the download contains --}}
        <p class="max-w-prose text-base text-gray-800">
            {{ __('You can download a copy of the data we hold about your account as a JSON file. It includes your name, email address, role, when you confirmed you are 18 or over, your allergy profile and consent date if you saved one, your listings with links to their photos, your notifications and, for food businesses, your business profile.') }}
        </p>

        {{-- The download button. It's a link, so it works with the keyboard too. --}}
        <x-button :href="route('account.export.download')">
            <x-icon name="download" class="h-5 w-5" />
            {{ __('Download my data') }}
        </x-button>
    </x-card>
</x-app-layout>
