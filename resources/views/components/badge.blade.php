{{-- A small rounded tag, like "Vegan" or "Milk". Each kind has its own colour, but the
     words are always shown too, so nobody has to rely on the colour.
     type: "allergen", "dietary", "date", "status", or "new" and "highlight" (amber, for things to notice).
     value: for "date", the date type (use_by or best_before); for "status", the reservation or listing status.
     Status badges also get a small shape before the words (a clock for pending, a tick for
     confirmed and so on). The shape is extra help only (aria-hidden), the words say it all. --}}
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

// The shape for status badges: a clock, a tick, a bag, or a line for anything finished
$shape = $type === 'status' ? match ($value) {
    'pending' => 'clock',
    'active', 'confirmed' => 'tick',
    'collected' => 'bag',
    default => 'line',
} : null;
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold ring-1 ring-inset '.$colours]) }}>
    @if ($shape)
        <svg aria-hidden="true" class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
            @switch($shape)
                @case('clock')
                    <circle cx="12" cy="12" r="9" /><path d="M12 7v5l3 2" />
                    @break
                @case('tick')
                    <path d="m5 12 5 5 9-10" />
                    @break
                @case('bag')
                    <path d="M5 8h14l-1 12H6z" /><path d="M9 8a3 3 0 0 1 6 0" />
                    @break
                @default
                    <path d="M6 12h12" />
            @endswitch
        </svg>
    @endif
    {{ $slot }}
</span>
