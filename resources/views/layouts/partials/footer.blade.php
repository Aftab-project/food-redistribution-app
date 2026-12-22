{{-- The footer, shared by the home page and every logged-in page: the app name, links to
     the main pages and the OpenStreetMap credit. --}}
<footer class="mt-auto border-t border-brand-100 bg-white">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:grid-cols-3 sm:px-6">
        <div class="space-y-2">
            <p class="flex items-center gap-2 text-lg font-extrabold text-brand-900">
                <x-application-logo class="h-8 w-8" />
                {{ config('app.name') }}
            </p>
            <p class="max-w-xs text-sm text-gray-700">{{ __('Free food sharing with people near you.') }}</p>
        </div>

        <nav aria-label="{{ __('Footer') }}">
            <ul class="space-y-1">
                <li><a href="{{ route('search.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4 hover:decoration-2">{{ __('Find food') }}</a></li>
                <li><a href="{{ route('listings.create') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4 hover:decoration-2">{{ __('List food') }}</a></li>
                @auth
                    <li><a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4 hover:decoration-2">{{ __('Dashboard') }}</a></li>
                @else
                    <li><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4 hover:decoration-2">{{ __('Log in') }}</a></li>
                    <li><a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4 hover:decoration-2">{{ __('Register') }}</a></li>
                @endauth
            </ul>
        </nav>

        {{-- The search map uses OpenStreetMap, so it gets the credit here too --}}
        <p class="text-sm text-gray-700">
            {{ __('Map data') }} &copy; <a href="https://www.openstreetmap.org/copyright" class="font-semibold text-brand-900 underline">OpenStreetMap</a> {{ __('contributors') }}
        </p>
    </div>
</footer>
