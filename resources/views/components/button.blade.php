{{-- The app's button. I use it everywhere instead of repeating button styles.
     variant: "primary" (green, the main action), "secondary" (white with a green border)
     or "danger" (red, for things like withdrawing or deleting).
     If I give it an href it becomes a link that looks like a button; otherwise it's a real button.
     It's at least 44px tall so it's easy to tap on a phone. --}}
@props(['variant' => 'primary', 'href' => null])

@php
$colours = match ($variant) {
    'secondary' => 'bg-white text-brand-900 border-2 border-brand-800 hover:bg-brand-50',
    'danger' => 'bg-red-700 text-white border-2 border-red-700 hover:bg-red-800 hover:border-red-800',
    default => 'bg-brand-800 text-white border-2 border-brand-800 hover:bg-brand-900 hover:border-brand-900',
};
$classes = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-5 py-2 text-base font-bold shadow-sm transition disabled:cursor-not-allowed disabled:opacity-60 '.$colours;
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    {{-- A button inside a form sends the form, unless I say type="button" --}}
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
