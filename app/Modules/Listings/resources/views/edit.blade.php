{{-- Issue #6: the "Edit listing" page. Only the donor can open it. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="pencil">{{ __('Edit listing') }}</x-slot>

    <x-card class="max-w-4xl">
        {{-- The same form, filled in with this listing's details --}}
        {{-- enctype="multipart/form-data" lets the form send photo files (issue #21) --}}
        <form method="post" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="space-y-8">
            @method('put')
            @include('listings::partials.form', ['listing' => $listing])

            {{-- The buttons, with a line above them so they're easy to find at the end of the form --}}
            <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-6">
                <x-button size="lg">{{ __('Save changes') }}</x-button>
                <x-button variant="secondary" :href="route('listings.show', $listing)">{{ __('Cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
