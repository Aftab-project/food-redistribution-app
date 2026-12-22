{{-- The dashboard people see after logging in. It came with Laravel Breeze.
     It's a friendly start page with links to the main things people can do. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="dashboard">{{ __('Hello, :name', ['name' => Auth::user()->name]) }}</x-slot>

    <p class="mb-6 text-lg text-gray-800">{{ __("You're logged in!") }} {{ __('What would you like to do?') }}</p>

    {{-- One card for each main page, each with a small icon next to its heading --}}
    <div class="grid gap-4 sm:grid-cols-2">
        <x-card class="flex flex-col items-start gap-3">
            <h2 class="flex items-center gap-3 text-xl font-extrabold text-gray-900">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                    <x-icon name="search" class="h-5 w-5" />
                </span>
                {{ __('Find food') }}
            </h2>
            <p class="text-base text-gray-800">{{ __('Search for food near you and reserve what you need.') }}</p>
            <x-button :href="route('search.index')">{{ __('Find food') }}</x-button>
        </x-card>

        {{-- The "List food" button only shows if they're allowed to post --}}
        <x-card class="flex flex-col items-start gap-3">
            <h2 class="flex items-center gap-3 text-xl font-extrabold text-gray-900">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                    <x-icon name="package" class="h-5 w-5" />
                </span>
                {{ __('My listings') }}
            </h2>
            <p class="text-base text-gray-800">{{ __('Share food you don\'t need, and see who has reserved it.') }}</p>
            <div class="flex flex-wrap gap-3">
                @can('create', App\Modules\Listings\Models\Listing::class)
                    <x-button :href="route('listings.create')">{{ __('List food') }}</x-button>
                @endcan
                <x-button variant="secondary" :href="route('listings.mine')">{{ __('My listings') }}</x-button>
            </div>
        </x-card>

        <x-card class="flex flex-col items-start gap-3">
            <h2 class="flex items-center gap-3 text-xl font-extrabold text-gray-900">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                    <x-icon name="calendar-check" class="h-5 w-5" />
                </span>
                {{ __('My reservations') }}
            </h2>
            <p class="text-base text-gray-800">{{ __('See the food you\'ve reserved and where to collect it.') }}</p>
            <x-button variant="secondary" :href="route('reservations.index')">{{ __('My reservations') }}</x-button>
        </x-card>

        <x-card class="flex flex-col items-start gap-3">
            <h2 class="flex items-center gap-3 text-xl font-extrabold text-gray-900">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                    <x-icon name="bell" class="h-5 w-5" />
                </span>
                {{ __('Notifications') }}
            </h2>
            <p class="text-base text-gray-800">{{ __('Updates about your listings and reservations.') }}</p>
            <x-button variant="secondary" :href="route('notifications.index')">{{ __('Notifications') }}</x-button>
        </x-card>
    </div>
</x-app-layout>
