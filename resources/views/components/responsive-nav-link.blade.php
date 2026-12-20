{{-- A link in the menu on small screens, like phones. It came with Laravel Breeze.
     The page you're on has a thick green bar on the left, bold text and aria-current="page". --}}
@props(['active'])

@php
$classes = ($active ?? false)
            ? 'flex min-h-12 w-full items-center ps-3 pe-4 border-l-4 border-brand-800 text-start text-base font-extrabold text-brand-900 bg-brand-50'
            : 'flex min-h-12 w-full items-center ps-3 pe-4 border-l-4 border-transparent text-start text-base font-semibold text-gray-700 hover:text-brand-900 hover:bg-brand-50 hover:border-brand-300';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
