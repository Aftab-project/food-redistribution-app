{{-- Shows error messages in red under a form box. It came with Laravel Breeze.
     Each message starts with a small warning icon, so it doesn't rely on the red colour alone. --}}
@props(['messages'])

{{-- Only show the list if there are errors, one line for each --}}
@if ($messages)
    <ul {{ $attributes->merge(['class' => 'text-sm font-semibold text-red-700 space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li class="flex items-start gap-1">
                <svg aria-hidden="true" class="mt-0.5 h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>{{ $message }}</span>
            </li>
        @endforeach
    </ul>
@endif
