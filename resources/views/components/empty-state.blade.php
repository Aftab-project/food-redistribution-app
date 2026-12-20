{{-- The message shown when a list has nothing in it yet, like "You haven't listed any food yet."
     The message goes in the slot. An optional "action" slot can hold a button, like "Find food". --}}
<div {{ $attributes->merge(['class' => 'rounded-2xl border-2 border-dashed border-brand-300 bg-white/70 p-8 text-center']) }}>
    {{-- A simple plate icon, just for decoration --}}
    <svg aria-hidden="true" class="mx-auto h-10 w-10 text-brand-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
        <circle cx="12" cy="12" r="9" />
        <circle cx="12" cy="12" r="5" />
    </svg>
    <p class="mt-3 text-base font-semibold text-gray-800">{{ $slot }}</p>

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
