{{-- A small rounded tag, like "Vegan" or "Milk". Each kind has its own colour, but the
     words are always shown too, so nobody has to rely on the colour.
     type: "allergen", "dietary", "date", "status", or "new" and "highlight" (amber, for things to notice).
     value: for "date", the date type (use_by or best_before); for "status", the reservation or listing status. --}}
@props(['type' => 'dietary', 'value' => null])

@php
$colours = match ($type) {
    'allergen' => 'bg-purple-50 text-purple-900 ring-purple-300',
    'dietary' => 'bg-brand-50 text-brand-900 ring-brand-300',
    // Use-by is blue, best-before is the muted yellow
    'date' => $value === 'best_before'
        ? 'bg-yellow-50 text-yellow-900 ring-yellow-400'
        : 'bg-sky-50 text-sky-900 ring-sky-300',
    'status' => match ($value) {
        'pending' => 'bg-accent-50 text-accent-900 ring-accent-300',
        'active', 'confirmed' => 'bg-brand-50 text-brand-900 ring-brand-300',
        'collected' => 'bg-sky-50 text-sky-900 ring-sky-300',
        // Cancelled, no-show, expired and withdrawn are all finished, so they're grey
        default => 'bg-gray-100 text-gray-800 ring-gray-300',
    },
    'new', 'highlight' => 'bg-accent-100 text-accent-900 ring-accent-400',
    default => 'bg-gray-100 text-gray-800 ring-gray-300',
};
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset '.$colours]) }}>
    {{ $slot }}
</span>
