{{-- Issue #6: the "Edit listing" page. Only the donor can open it. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="pencil">{{ __('Edit listing') }}</x-slot>

    <x-card class="max-w-2xl">
        {{-- The same form, filled in with this listing's details --}}
        {{-- enctype="multipart/form-data" lets the form send photo files (issue #21) --}}
        <form method="post" action="{{ route('listings.update', $listing) }}" enctype="multipart/form-data" class="space-y-6">
            @method('put')
            @include('listings::partials.form', ['listing' => $listing])

            <div class="flex flex-wrap items-center gap-3">
                <x-button>{{ __('Save changes') }}</x-button>
                <x-button variant="secondary" :href="route('listings.show', $listing)">{{ __('Cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
