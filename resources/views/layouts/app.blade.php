{{-- The layout for pages you see when logged in. Every such page sits inside this.
     It came with Laravel Breeze. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="min-h-screen bg-cream font-sans text-gray-900 antialiased">
        @include('layouts.partials.skip-link')

        {{-- The menu at the top --}}
        @include('layouts.navigation')

        <!-- Page Content -->
        <main id="main" class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-10">
            {{-- The page heading. Each page gives the words, and this makes it the page's one h1. --}}
            @isset($header)
                <h1 class="mb-6 text-3xl font-extrabold leading-tight text-gray-900">
                    {{ $header }}
                </h1>
            @endisset

            {{ $slot }}
        </main>
    </body>
</html>
