{{-- A label for a form box, so everyone (including screen readers) knows what to fill in.
     With "inline" it's the label around a tick box or radio button instead: the box and its
     words sit side by side, and the line is at least 44px tall so it's easy to tap.
     With "chip" as well, the tick box and words sit in a bordered box that turns green when
     it's ticked. The tick box itself still shows, so it doesn't rely on the colour. --}}
@props(['value' => null, 'inline' => false, 'chip' => false])

@if ($inline)
    <label {{ $attributes->merge(['class' => 'flex min-h-11 cursor-pointer items-start gap-3 py-2 text-base text-gray-800'.($chip ? ' rounded-xl border border-gray-300 bg-white px-3 transition-colors hover:border-brand-600 has-[:checked]:border-brand-700 has-[:checked]:bg-brand-50 has-[:checked]:font-semibold has-[:checked]:text-brand-900 motion-reduce:transition-none' : '')]) }}>
        {{ $value ?? $slot }}
    </label>
@else
    <label {{ $attributes->merge(['class' => 'block text-base font-bold text-gray-900']) }}>
        {{ $value ?? $slot }}
    </label>
@endif
