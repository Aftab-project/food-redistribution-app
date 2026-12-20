{{-- The layout for pages like login and sign up, for people who aren't logged in.
     It came with Laravel Breeze. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('layouts.partials.head')
    </head>
    <body class="min-h-screen bg-cream font-sans text-gray-900 antialiased">
        @include('layouts.partials.skip-link')

        <div class="flex min-h-screen flex-col items-center px-4 pt-8 sm:justify-center sm:pt-0">
            {{-- The logo and app name, which link back to the home page --}}
            <header>
                <a href="/" class="flex items-center gap-3 rounded-xl text-2xl font-extrabold text-brand-900">
                    <x-application-logo class="h-12 w-12" />
                    {{ config('app.name') }}
                </a>
            </header>

            {{-- The white box where the page's form goes --}}
            <main id="main" class="mt-6 w-full sm:max-w-md">
                <x-card>
                    {{-- The page heading, if the page gives one --}}
                    @isset($heading)
                        <h1 class="mb-4 text-2xl font-extrabold text-gray-900">{{ $heading }}</h1>
                    @endisset

                    {{ $slot }}
                </x-card>
            </main>
        </div>
    </body>
</html>
