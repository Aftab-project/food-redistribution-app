{{-- Issue #6: the "List food" page. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="circle-plus" :description="__('Share food you won\'t use in time.')">{{ __('List food') }}</x-slot>

    <x-card class="max-w-4xl">
        {{-- The form. It's empty here, so I pass no listing. --}}
        {{-- enctype="multipart/form-data" lets the form send photo files (issue #21) --}}
        <form method="post" action="{{ route('listings.store') }}" enctype="multipart/form-data" class="space-y-8">
            @include('listings::partials.form', ['listing' => null])

            {{-- The save button, with a line above it so it's easy to find at the end of the form --}}
            <div class="border-t border-gray-200 pt-6">
                <x-button size="lg" class="w-full sm:w-auto">{{ __('Save listing') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
