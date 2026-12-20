{{-- Shows a green message, like "We have emailed your password reset link". It came with Laravel Breeze.
     It now uses the shared alert box. --}}
@props(['status'])

{{-- Only show it if there's a message --}}
@if ($status)
    <div {{ $attributes }}>
        <x-alert type="success">{{ $status }}</x-alert>
    </div>
@endif
