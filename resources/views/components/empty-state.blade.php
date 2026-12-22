{{-- The message shown when a list has nothing in it yet, like "You haven't listed any food yet."
     The message goes in the slot. An optional "action" slot can hold a button, like "Find food".
     hint: an optional second line saying what to do next.
     compact: a smaller version with no picture, for use inside a card.
     The picture is an empty basket with a leaf. It's decoration only (aria-hidden), because the
     message says what's going on. --}}
@props(['hint' => null, 'compact' => false])

<div {{ $attributes->merge(['class' => 'rounded-2xl border-2 border-dashed border-brand-300 bg-white/70 text-center '.($compact ? 'p-5' : 'px-6 py-10')]) }}>
    @unless ($compact)
        <svg aria-hidden="true" class="mx-auto h-24 w-32" viewBox="0 0 160 120" xmlns="http://www.w3.org/2000/svg">
            {{-- A soft round shape behind the basket --}}
            <ellipse cx="80" cy="66" rx="66" ry="46" fill="#dcfce7" />
            {{-- The handle --}}
            <path d="M50 62 C54 22 106 22 110 62" fill="none" stroke="#166534" stroke-width="6" stroke-linecap="round" />
            {{-- A leaf peeking out --}}
            <path d="M86 58 C88 40 104 34 114 36 C112 50 100 60 86 58 Z" fill="#4ade80" stroke="#166534" stroke-width="2" />
            {{-- The basket, with its rim and weave lines --}}
            <path d="M38 64 H122 L113 100 Q112 104 107 104 H53 Q48 104 47 100 Z" fill="#fbbf24" />
            <rect x="34" y="56" width="92" height="12" rx="6" fill="#b45309" />
            <path d="M45 80 H115 M48 92 H112 M64 68 L66 104 M80 68 V104 M96 68 L94 104" stroke="#b45309" stroke-width="2" stroke-linecap="round" />
            {{-- Two little sparkles --}}
            <circle cx="30" cy="34" r="3" fill="#f59e0b" />
            <circle cx="132" cy="28" r="4" fill="#f59e0b" />
        </svg>
    @endunless

    <p @class(['text-base font-bold text-gray-900', 'mt-4 text-lg' => ! $compact])>{{ $slot }}</p>

    @if ($hint)
        <p class="mx-auto mt-1 max-w-md text-base text-gray-700">{{ $hint }}</p>
    @endif

    @isset($action)
        <div class="mt-5 flex flex-wrap justify-center gap-3">{{ $action }}</div>
    @endisset
</div>
