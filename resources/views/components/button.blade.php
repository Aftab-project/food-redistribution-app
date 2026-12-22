{{-- The app's button. I use it everywhere instead of repeating button styles.
     variant: "primary" (green, the main action), "secondary" (white with a green border),
     "ghost" (just green words, for small extra actions like "Report photo")
     or "danger" (red, for things like withdrawing or deleting).
     size: "md" (the normal size) or "lg" (bigger, for the main button on a page).
     If I give it an href it becomes a link that looks like a button; otherwise it's a real button.
     It's at least 44px tall so it's easy to tap on a phone.
     It moves down a tiny bit when pressed, unless the person has asked for less motion. --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null])

@php
$colours = match ($variant) {
    'secondary' => 'shadow-sm bg-white text-brand-900 border-2 border-brand-800 hover:bg-brand-50',
    'ghost' => 'bg-transparent text-brand-900 border-2 border-transparent underline decoration-2 underline-offset-4 hover:bg-brand-50',
    'danger' => 'shadow-sm bg-red-700 text-white border-2 border-red-700 hover:bg-red-800 hover:border-red-800',
    default => 'shadow-sm bg-brand-800 text-white border-2 border-brand-800 hover:bg-brand-900 hover:border-brand-900',
};
$sizes = match ($size) {
    'lg' => 'min-h-12 px-6 py-3 text-lg',
    default => 'min-h-11 px-5 py-2 text-base',
};
$classes = 'inline-flex items-center justify-center gap-2 rounded-xl font-bold transition duration-150 active:translate-y-px motion-reduce:transition-none motion-reduce:active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-60 '.$sizes.' '.$colours;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    {{-- A button inside a form sends the form, unless I say type="button" --}}
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
