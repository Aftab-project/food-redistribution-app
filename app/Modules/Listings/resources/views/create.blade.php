{{-- Issue #6: the "List food" page. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="circle-plus">{{ __('List food') }}</x-slot>

    <x-card class="max-w-2xl">
        {{-- The form. It's empty here, so I pass no listing. --}}
        {{-- enctype="multipart/form-data" lets the form send photo files (issue #21) --}}
        <form method="post" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="space-y-6">
            @include('listings::partials.form', ['listing' => null])

            <x-button>{{ __('Save listing') }}</x-button>
        </form>
    </x-card>
</x-app-layout>
