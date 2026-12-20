{{-- The layout for pages you see when logged in. Every such page sits inside this.
     It came with Laravel Breeze. --}}
<!DOCTYPE html>
{{-- The page language, so screen readers use the right voice --}}
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        {{-- Makes the page fit phone screens --}}
        <meta name="viewport" content="width=device-width, initial-scale=1">
        {{-- A security token that scripts can use when they send forms --}}
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- The name shown on the browser tab --}}
        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
            {{-- The menu at the top --}}
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
