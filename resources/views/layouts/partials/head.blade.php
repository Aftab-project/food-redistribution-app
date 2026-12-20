{{-- The <head> part shared by every layout, so the font and styles are set in one place. --}}
<meta charset="utf-8">
{{-- Makes the page fit phone screens --}}
<meta name="viewport" content="width=device-width, initial-scale=1">
{{-- A security token that scripts can use when they send forms --}}
<meta name="csrf-token" content="{{ csrf_token() }}">

{{-- The name shown on the browser tab. It comes from APP_NAME in .env, so I can change it in one place. --}}
<title>{{ config('app.name') }}</title>

<!-- Fonts -->
{{-- Nunito from Bunny Fonts, which is free and doesn't track people --}}
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=nunito:400,600,700,800&display=swap" rel="stylesheet" />

<!-- Scripts -->
@vite(['resources/css/app.css', 'resources/js/app.js'])
