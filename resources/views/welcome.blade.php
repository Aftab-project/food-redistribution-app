{{-- The home page. It replaces Laravel's standard welcome page.
     It says what the app does, has "Find food" and "List food" buttons, a three-step
     "How it works", who the app is for, a short food safety note and a footer.
     Anyone can see it, logged in or not. The "Find food" and "List food" pages ask people
     to log in first if they haven't. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="min-h-screen bg-cream font-sans text-gray-900 antialiased">
        @include('layouts.partials.skip-link')

        {{-- The top bar: the logo and app name, then "Find food" and "List food", then log in and
             register (or the dashboard if logged in). On phones the links go in a menu that the
             menu button opens. Alpine keeps track of whether it's open. --}}
        <header x-data="{ open: false }" class="border-b border-brand-100 bg-white shadow-sm">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="/" class="flex items-center gap-2 rounded-xl text-lg font-extrabold text-brand-900">
                    <x-application-logo class="h-9 w-9" />
                    <span>{{ config('app.name') }}</span>
                </a>

                {{-- The links on bigger screens --}}
                <nav aria-label="{{ __('Main menu') }}" class="hidden items-center gap-2 sm:flex">
                    <a href="{{ route('search.index') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 font-bold text-brand-900 hover:bg-brand-50">{{ __('Find food') }}</a>
                    <a href="{{ route('listings.create') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 font-bold text-brand-900 hover:bg-brand-50">{{ __('List food') }}</a>
                    @if (Route::has('login'))
                        @auth
                            <x-button variant="secondary" :href="route('dashboard')">{{ __('Dashboard') }}</x-button>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-xl px-3 font-bold text-brand-900 underline decoration-2 underline-offset-4">{{ __('Log in') }}</a>
                            @if (Route::has('register'))
                                <x-button variant="secondary" :href="route('register')">{{ __('Register') }}</x-button>
                            @endif
                        @endauth
                    @endif
                </nav>

                {{-- The menu button on phones. aria-expanded tells screen readers if the menu is open. --}}
                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="home-menu"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-brand-900 hover:bg-brand-50 sm:hidden">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <svg aria-hidden="true" class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- The phone menu, with the same links --}}
            <nav id="home-menu" aria-label="{{ __('Main menu') }}" :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-brand-100 pb-3 pt-2 sm:hidden">
                <x-responsive-nav-link :href="route('search.index')">{{ __('Find food') }}</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('listings.create')">{{ __('List food') }}</x-responsive-nav-link>
                @if (Route::has('login'))
                    @auth
                        <x-responsive-nav-link :href="route('dashboard')">{{ __('Dashboard') }}</x-responsive-nav-link>
                    @else
                        <x-responsive-nav-link :href="route('login')">{{ __('Log in') }}</x-responsive-nav-link>
                        @if (Route::has('register'))
                            <x-responsive-nav-link :href="route('register')">{{ __('Register') }}</x-responsive-nav-link>
                        @endif
                    @endauth
                @endif
            </nav>
        </header>

        <main id="main">
            {{-- The hero: what the app does and the two main buttons on the left, and a picture
                 of a food basket on the right. On phones the picture goes underneath. --}}
            <section aria-labelledby="intro-heading" class="overflow-hidden bg-gradient-to-b from-white to-cream">
                <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 pb-4 pt-10 sm:px-6 md:grid-cols-2 md:pb-6 md:pt-16">
                    <div class="space-y-6">
                        {{-- The small pill above the heading --}}
                        <p class="inline-flex items-center gap-2 rounded-full bg-accent-100 px-4 py-1.5 text-sm font-bold text-accent-900 ring-1 ring-accent-300">
                            <x-icon name="leaf" class="h-4 w-4" />
                            {{ __('Free · Local · Safe') }}
                        </p>
                        <h1 id="intro-heading" class="text-4xl font-extrabold leading-tight text-gray-900 sm:text-5xl">
                            {{ __('Share spare food with people near you') }}
                        </h1>
                        <p class="text-lg text-gray-800">
                            {{ __(':app is free. People and small food businesses list food they don\'t need, and people nearby reserve it and collect it before it goes out of date.', ['app' => config('app.name')]) }}
                        </p>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <x-button :href="route('search.index')" class="text-lg">
                                <x-icon name="search" class="h-5 w-5" />
                                {{ __('Find food') }}
                            </x-button>
                            <x-button variant="secondary" :href="route('listings.create')" class="text-lg">
                                <x-icon name="circle-plus" class="h-5 w-5" />
                                {{ __('List food') }}
                            </x-button>
                        </div>
                    </div>

                    {{-- My own drawing of a basket with bread, a carrot, greens, an apple and a sealed
                         pack, with soft blob shapes behind it. It's decoration only (aria-hidden),
                         because the text next to it already says what the app does. --}}
                    <div class="mx-auto w-full max-w-md">
                        <svg aria-hidden="true" viewBox="0 0 480 420" xmlns="http://www.w3.org/2000/svg" class="h-auto w-full">
                            {{-- Soft blob shapes behind the basket --}}
                            <path d="M248 28c74-6 168 30 196 102 28 72-12 150-70 202-58 52-150 74-226 44C72 346 20 270 30 190 40 110 112 40 248 28Z" fill="#dcfce7" />
                            <path d="M392 52c34 8 60 40 54 74-6 34-44 52-78 44-34-8-52-44-44-74 8-30 34-52 68-44Z" fill="#fef3c7" />
                            <path d="M70 300c26-8 58 6 66 32 8 26-10 54-38 60-28 6-56-10-60-36-4-26 6-48 32-56Z" fill="#e0f2fe" />

                            {{-- The basket handle, behind the food --}}
                            <path d="M140 244 C150 110 330 110 340 244" fill="none" stroke="#166534" stroke-width="14" stroke-linecap="round" />

                            {{-- A loaf of bread (a baguette), tilted --}}
                            <g transform="rotate(-28 210 190)">
                                <rect x="120" y="170" width="180" height="42" rx="21" fill="#e9b872" stroke="#a16207" stroke-width="3" />
                                <path d="M160 178 l14 26 M196 178 l14 26 M232 178 l14 26 M268 178 l12 22" stroke="#a16207" stroke-width="3" stroke-linecap="round" />
                            </g>

                            {{-- A sealed pack with a green label and a zig-zag sealed top --}}
                            <rect x="262" y="128" width="84" height="122" rx="10" fill="#ffffff" stroke="#166534" stroke-width="4" />
                            <path d="M262 142 l10.5 -8 10.5 8 10.5 -8 10.5 8 10.5 -8 10.5 8 10.5 -8 10.5 8" fill="none" stroke="#166534" stroke-width="3" stroke-linejoin="round" />
                            <rect x="262" y="172" width="84" height="40" fill="#16a34a" />
                            <path d="M292 200 c2-12 12-16 20-15 -1 9-8 16-20 15Z" fill="#ffffff" />

                            {{-- A carrot with its leafy top --}}
                            <path d="M176 152 L204 152 L188 252 Z" fill="#f97316" stroke="#c2410c" stroke-width="3" stroke-linejoin="round" />
                            <path d="M184 172 h10 M186 192 h8 M187 212 h6" stroke="#c2410c" stroke-width="3" stroke-linecap="round" />
                            <path d="M190 152 C182 132 170 124 160 122 M190 152 C190 130 194 118 200 110 M190 152 C200 136 212 130 222 130" fill="none" stroke="#16a34a" stroke-width="6" stroke-linecap="round" />

                            {{-- Leafy greens --}}
                            <circle cx="140" cy="238" r="24" fill="#4ade80" stroke="#15803d" stroke-width="3" />
                            <circle cx="166" cy="226" r="22" fill="#22c55e" stroke="#15803d" stroke-width="3" />

                            {{-- An apple with a leaf --}}
                            <circle cx="322" cy="234" r="34" fill="#ef4444" stroke="#b91c1c" stroke-width="3" />
                            <path d="M310 216 c4-6 10-8 14-8" fill="none" stroke="#fecaca" stroke-width="5" stroke-linecap="round" />
                            <path d="M322 200 v-14" stroke="#78350f" stroke-width="4" stroke-linecap="round" />
                            <path d="M324 192 c6-12 18-14 26-12 -4 10-14 16-26 12Z" fill="#22c55e" stroke="#15803d" stroke-width="2" />

                            {{-- The basket itself, in front of the food, with weave lines --}}
                            <path d="M112 256 H368 L344 372 Q342 382 332 382 H148 Q138 382 136 372 Z" fill="#fbbf24" />
                            <path d="M124 290 H356 M130 322 H350 M136 354 H344" stroke="#b45309" stroke-width="4" stroke-linecap="round" />
                            <path d="M170 262 L176 380 M214 262 L216 380 M258 262 L256 380 M302 262 L298 380" stroke="#b45309" stroke-width="4" stroke-linecap="round" />
                            <rect x="98" y="240" width="284" height="28" rx="14" fill="#b45309" />

                            {{-- A few little sparkles --}}
                            <circle cx="92" cy="120" r="6" fill="#f59e0b" />
                            <circle cx="408" cy="236" r="5" fill="#16a34a" />
                            <circle cx="420" cy="320" r="7" fill="#f59e0b" />
                        </svg>
                    </div>
                </div>
            </section>

            {{-- How it works, in three steps. It's a numbered list, so screen readers say "1 of 3" and so on. --}}
            <section aria-labelledby="how-heading" class="mx-auto max-w-6xl space-y-6 px-4 pb-12 pt-6 sm:px-6">
                <h2 id="how-heading" class="text-3xl font-extrabold text-gray-900">{{ __('How it works') }}</h2>
                <ol class="grid items-stretch gap-5 sm:grid-cols-3">
                    <x-card as="li" class="space-y-3 transition hover:-translate-y-1 hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-accent-100 text-accent-800">
                            <x-icon name="clipboard-list" class="h-7 w-7" />
                        </span>
                        <p aria-hidden="true" class="text-sm font-bold uppercase tracking-wide text-gray-700">{{ __('Step 1') }}</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('List') }}</h3>
                        <p class="text-base text-gray-800">{{ __('Add the food, how many portions there are, the date on the pack, any allergens and a time to pick it up.') }}</p>
                    </x-card>
                    <x-card as="li" class="space-y-3 transition hover:-translate-y-1 hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-100 text-brand-800">
                            <x-icon name="calendar-check" class="h-7 w-7" />
                        </span>
                        <p aria-hidden="true" class="text-sm font-bold uppercase tracking-wide text-gray-700">{{ __('Step 2') }}</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('Reserve') }}</h3>
                        <p class="text-base text-gray-800">{{ __('Search for food near you, hide anything with allergens you avoid or the wrong diet, and reserve the portions you need.') }}</p>
                    </x-card>
                    <x-card as="li" class="space-y-3 transition hover:-translate-y-1 hover:shadow-md motion-reduce:transform-none motion-reduce:transition-none">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-sky-100 text-sky-800">
                            <x-icon name="map-pin" class="h-7 w-7" />
                        </span>
                        <p aria-hidden="true" class="text-sm font-bold uppercase tracking-wide text-gray-700">{{ __('Step 3') }}</p>
                        <h3 class="text-xl font-extrabold text-brand-900">{{ __('Collect') }}</h3>
                        <p class="text-base text-gray-800">{{ __('When the donor confirms, you see the pickup address. Collect the food during the pickup time.') }}</p>
                    </x-card>
                </ol>
            </section>

            {{-- Who the app is for --}}
            <section aria-labelledby="who-heading" class="bg-brand-50">
                <div class="mx-auto max-w-6xl space-y-6 px-4 py-12 sm:px-6">
                    <h2 id="who-heading" class="text-3xl font-extrabold text-gray-900">{{ __('Who it\'s for') }}</h2>
                    <ul class="grid gap-5 sm:grid-cols-3">
                        <x-card as="li" class="space-y-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-brand-800 ring-1 ring-brand-200">
                                <x-icon name="house" />
                            </span>
                            <h3 class="text-xl font-extrabold text-gray-900">{{ __('Households') }}</h3>
                            <p class="text-base text-gray-800">{{ __('Got food you won\'t use in time? Share sealed packs or whole fruit and veg, or find food near you.') }}</p>
                        </x-card>
                        <x-card as="li" class="space-y-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-brand-800 ring-1 ring-brand-200">
                                <x-icon name="store" />
                            </span>
                            <h3 class="text-xl font-extrabold text-gray-900">{{ __('Small food businesses') }}</h3>
                            <p class="text-base text-gray-800">{{ __('Cafés, bakeries and shops can share surplus food. Add your food business registration number to start listing.') }}</p>
                        </x-card>
                        <x-card as="li" class="space-y-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-brand-800 ring-1 ring-brand-200">
                                <x-icon name="heart" />
                            </span>
                            <h3 class="text-xl font-extrabold text-gray-900">{{ __('Charities and community groups') }}</h3>
                            <p class="text-base text-gray-800">{{ __('Reserve and collect food nearby to share with the people you support.') }}</p>
                        </x-card>
                    </ul>
                </div>
            </section>

            {{-- A short food safety note in a calm card. These are the app's own rules (see CLAUDE.md). --}}
            <section aria-labelledby="safety-heading" class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                <x-card class="flex flex-col gap-4 sm:flex-row sm:items-start">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-800 ring-1 ring-brand-200">
                        <x-icon name="shield-check" />
                    </span>
                    <div class="space-y-2">
                        <h2 id="safety-heading" class="text-2xl font-extrabold text-gray-900">{{ __('Food safety') }}</h2>
                        <ul class="list-disc space-y-1 ps-5 text-base text-gray-800">
                            <li>{{ __('Food past its use-by date is never shown. Food past its best-before date can be shared, with a notice.') }}</li>
                            <li>{{ __('People can only share sealed packaged food or whole raw produce, like fruit and vegetables. Home-cooked food can\'t be shared.') }}</li>
                            <li>{{ __('Always check the allergens. If the allergens are unknown and you have a food allergy or intolerance, don\'t eat it.') }}</li>
                        </ul>
                    </div>
                </x-card>
            </section>

            {{-- The deep green band with one more "Find food" button. "on-dark" makes the focus outline white here. --}}
            <section aria-labelledby="band-heading" class="on-dark bg-brand-800 text-white">
                <div class="mx-auto flex max-w-6xl flex-col items-start gap-5 px-4 py-12 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <h2 id="band-heading" class="text-2xl font-extrabold sm:text-3xl">{{ __('Good food shouldn\'t go to waste.') }}</h2>
                    <x-button variant="secondary" :href="route('search.index')" class="text-lg">
                        {{ __('Find food near you') }}
                        <x-icon name="arrow-right" class="h-5 w-5" />
                    </x-button>
                </div>
            </section>
        </main>

        {{-- The footer: the app name, links to the main pages and the OpenStreetMap credit --}}
        <footer class="border-t border-brand-100 bg-white">
            <div class="mx-auto grid max-w-6xl gap-6 px-4 py-10 sm:grid-cols-3 sm:px-6">
                <div class="space-y-2">
                    <p class="flex items-center gap-2 text-lg font-extrabold text-brand-900">
                        <x-application-logo class="h-8 w-8" />
                        {{ config('app.name') }}
                    </p>
                    <p class="text-sm text-gray-700">{{ __('Free food sharing with people near you.') }}</p>
                </div>

                <nav aria-label="{{ __('Footer') }}">
                    <ul class="space-y-1">
                        <li><a href="{{ route('search.index') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4">{{ __('Find food') }}</a></li>
                        <li><a href="{{ route('listings.create') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4">{{ __('List food') }}</a></li>
                        @auth
                            <li><a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4">{{ __('Dashboard') }}</a></li>
                        @else
                            <li><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4">{{ __('Log in') }}</a></li>
                            <li><a href="{{ route('register') }}" class="inline-flex min-h-11 items-center font-semibold text-brand-900 underline underline-offset-4">{{ __('Register') }}</a></li>
                        @endauth
                    </ul>
                </nav>

                {{-- The search map uses OpenStreetMap, so it gets the credit here too --}}
                <p class="text-sm text-gray-700">
                    {{ __('Map data') }} &copy; <a href="https://www.openstreetmap.org/copyright" class="font-semibold text-brand-900 underline">OpenStreetMap</a> {{ __('contributors') }}
                </p>
            </div>
        </footer>
    </body>
</html>
