{{-- A label for a form box, so everyone (including screen readers) knows what to type. It came with Laravel Breeze. --}}
@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-gray-700']) }}>
    {{ $value ?? $slot }}
</label>
