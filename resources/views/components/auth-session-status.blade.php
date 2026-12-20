{{-- Shows a green message, like "We have emailed your password reset link". It came with Laravel Breeze. --}}
@props(['status'])

{{-- Only show it if there's a message --}}
@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-green-600']) }}>
        {{ $status }}
    </div>
@endif
