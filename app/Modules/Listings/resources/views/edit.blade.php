{{-- Issue #6: the "Edit listing" page. Only the donor can open it. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Edit listing') }}</h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    {{-- The same form, filled in with this listing's details --}}
                    <form method="post" action="{{ route('listings.update', $listing) }}" class="space-y-6">
                        @method('put')
                        @include('listings::partials.form', ['listing' => $listing])

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Save changes') }}</x-primary-button>
                            <a href="{{ route('listings.show', $listing) }}" class="text-sm text-gray-700 underline rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
