{{-- The layout for pages you see when logged in. Every such page sits inside this.
     It came with Laravel Breeze. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="flex min-h-screen flex-col bg-cream font-sans text-gray-900 antialiased">
        @include('layouts.partials.skip-link')

        {{-- The menu at the top --}}
        @include('layouts.navigation')

        <!-- Page Content -->
        <main id="main" class="flex-1">
            {{-- The page heading, in a light green band. Each page gives the words, and this makes
                 it the page's one h1. A page can add a small icon with <x-slot name="header" icon="search">,
                 and a short line under the heading with description="...". --}}
            @isset($header)
                <div class="border-b border-brand-100 bg-brand-50">
                    <div class="mx-auto flex max-w-5xl items-start gap-4 px-4 py-6 sm:items-center sm:px-6 sm:py-8">
                        @if ($header->attributes->has('icon'))
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-white text-brand-800 shadow-sm ring-1 ring-brand-200">
                                <x-icon :name="$header->attributes->get('icon')" />
                            </span>
                        @endif
                        <div class="min-w-0 space-y-1">
                            <h1 class="text-2xl font-extrabold leading-tight text-gray-900 sm:text-3xl">
                                {{ $header }}
                            </h1>
                            @if ($header->attributes->has('description'))
                                <p class="max-w-prose text-base text-gray-800">{{ $header->attributes->get('description') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            @endisset

            <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-10">
                {{ $slot }}
            </div>
        </main>

        {{-- The footer at the bottom of every page --}}
        @include('layouts.partials.footer')
    </body>
</html>
