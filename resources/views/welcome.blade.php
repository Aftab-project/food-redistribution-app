{{-- The home page. It replaces Laravel's standard welcome page.
     It says what the app does, has "Find food" and "List food" buttons, a three-step
     "How it works" and a short food safety note. Anyone can see it, logged in or not.
     The "Find food" and "List food" pages ask people to log in first if they haven't. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="min-h-screen bg-cream font-sans text-gray-900 antialiased">
        @include('layouts.partials.skip-link')

        {{-- The top bar: the logo and app name, then log in and register (or the dashboard if logged in) --}}
        <header class="border-b border-brand-100 bg-white shadow-sm">
            <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="/" class="flex items-center gap-2 rounded-xl text-lg font-extrabold text-brand-900">
                    <x-application-logo class="h-9 w-9" />
                    <span>{{ config('app.name') }}</span>
                </a>

                @if (Route::has('login'))
                    <nav aria-label="{{ __('Account') }}" class="flex items-center gap-2">
                        @auth
                            <x-button variant="secondary" :href="route('dashboard')">{{ __('Dashboard') }}</x-button>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 font-bold text-brand-900 underline decoration-2 underline-offset-4">{{ __('Log in') }}</a>
                            @if (Route::has('register'))
                                <x-button variant="secondary" :href="route('register')">{{ __('Register') }}</x-button>
                            @endif
                        @endauth
                    </nav>
                @endif
            </div>
        </header>

        <main id="main" class="mx-auto max-w-5xl space-y-12 px-4 py-10 sm:px-6 sm:py-16">
            {{-- What the app does, and the two main buttons --}}
            <section aria-labelledby="intro-heading" class="max-w-2xl space-y-5">
                <h1 id="intro-heading" class="text-4xl font-extrabold leading-tight text-gray-900 sm:text-5xl">
                    {{ __('Share spare food with people near you') }}
                </h1>
                <p class="text-lg text-gray-800">
                    {{ __(':app is free. People and small food businesses list food they don\'t need, and people nearby reserve it and collect it before it goes out of date.', ['app' => config('app.name')]) }}
                </p>
                <div class="flex flex-col gap-3 sm:flex-row">
                    <x-button :href="route('search.index')" class="text-lg">{{ __('Find food') }}</x-button>
                    <x-button variant="secondary" :href="route('listings.create')" class="text-lg">{{ __('List food') }}</x-button>
                </div>
            </section>

            {{-- How it works, in three steps. It's a numbered list, so screen readers say "1 of 3" and so on. --}}
            <section aria-labelledby="how-heading" class="space-y-5">
                <h2 id="how-heading" class="text-2xl font-extrabold text-gray-900">{{ __('How it works') }}</h2>
                <ol class="grid gap-4 sm:grid-cols-3">
                    <x-card as="li" class="space-y-2">
                        <p aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-accent-100 text-lg font-extrabold text-accent-900">1</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('List') }}</h3>
                        <p class="text-base text-gray-800">{{ __('Add the food, how many portions there are, the date on the pack, any allergens and a time to pick it up.') }}</p>
                    </x-card>
                    <x-card as="li" class="space-y-2">
                        <p aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-accent-100 text-lg font-extrabold text-accent-900">2</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('Reserve') }}</h3>
                        <p class="text-base text-gray-800">{{ __('Search for food near you, hide anything with allergens you avoid or the wrong diet, and reserve the portions you need.') }}</p>
                    </x-card>
                    <x-card as="li" class="space-y-2">
                        <p aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-accent-100 text-lg font-extrabold text-accent-900">3</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('Collect') }}</h3>
                        <p class="text-base text-gray-800">{{ __('When the donor confirms, you see the pickup address. Collect the food during the pickup time.') }}</p>
                    </x-card>
                </ol>
            </section>

            {{-- A short food safety note. These are the app's own rules (see CLAUDE.md). --}}
            <section aria-labelledby="safety-heading">
                <x-alert type="warning">
                    <h2 id="safety-heading" class="text-xl font-extrabold">{{ __('Food safety') }}</h2>
                    <ul class="list-disc space-y-1 ps-5">
                        <li>{{ __('Food past its use-by date is never shown. Food past its best-before date can be shared, with a notice.') }}</li>
                        <li>{{ __('People can only share sealed packaged food or whole raw produce, like fruit and vegetables. Home-cooked food can\'t be shared.') }}</li>
                        <li>{{ __('Always check the allergens. If the allergens are unknown and you have a food allergy or intolerance, don\'t eat it.') }}</li>
                    </ul>
                </x-alert>
            </section>
        </main>

        <footer class="border-t border-brand-100 bg-white">
            <p class="mx-auto max-w-5xl px-4 py-6 text-sm text-gray-700 sm:px-6">{{ config('app.name') }}</p>
        </footer>
    </body>
</html>
