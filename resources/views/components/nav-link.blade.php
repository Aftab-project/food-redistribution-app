{{-- A link in the top menu. It came with Laravel Breeze.
     The page you're on is bold with a thick green underline, and has aria-current="page"
     so screen readers say it too. --}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex min-h-11 items-center whitespace-nowrap px-1 border-b-4 border-brand-800 text-base font-extrabold text-brand-900'
            : 'inline-flex min-h-11 items-center whitespace-nowrap px-1 border-b-4 border-transparent text-base font-semibold text-gray-700 transition-colors hover:text-brand-900 hover:border-brand-300 motion-reduce:transition-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
