{{-- Shows error messages in red under a form box. It came with Laravel Breeze. --}}
@props(['messages'])

{{-- Only show the list if there are errors, one line for each --}}
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-sm text-red-600 space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
@endif
