{{-- Issue #6: the "List food" page. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('List food') }}</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    {{-- The form. It's empty here, so I pass no listing. --}}
                    <form method="post" action="{{ route('listings.store') }}" class="space-y-6">
                        @include('listings::partials.form', ['listing' => null])

                        <x-primary-button>{{ __('Save listing') }}</x-primary-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
