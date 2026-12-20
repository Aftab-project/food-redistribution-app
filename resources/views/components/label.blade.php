{{-- A label for a form box, so everyone (including screen readers) knows what to fill in.
     With "inline" it's the label around a tick box or radio button instead: the box and its
     words sit side by side, and the line is at least 44px tall so it's easy to tap. --}}
@props(['value' => null, 'inline' => false])

@if ($inline)
    <label {{ $attributes->merge(['class' => 'flex min-h-11 cursor-pointer items-start gap-3 py-2 text-base text-gray-800']) }}>
        {{ $value ?? $slot }}
    </label>
@else
    <label {{ $attributes->merge(['class' => 'block text-base font-bold text-gray-900']) }}>
        {{ $value ?? $slot }}
    </label>
@endif
