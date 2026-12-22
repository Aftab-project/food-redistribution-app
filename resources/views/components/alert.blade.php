{{-- A coloured message box with an icon, so the meaning doesn't rely on colour alone.
     type: "success" (green, e.g. "Saved."), "warning" (muted yellow, e.g. the best-before notice)
     or "error" (red, for errors and the unknown allergens warning).
     title: an optional bold first line.
     An optional "action" slot can hold a button or link under the message, like "View listing".
     Screen readers read success messages out politely (role="status") and errors straight
     away (role="alert"). A page can give a different role if it needs to. --}}
@props(['type' => 'success', 'title' => null])

@php
$styles = match ($type) {
    'warning' => ['box' => 'border-yellow-500 bg-yellow-50 text-yellow-900', 'icon' => 'bg-yellow-100', 'role' => 'note'],
    'error' => ['box' => 'border-red-700 bg-red-50 text-red-900', 'icon' => 'bg-red-100', 'role' => 'alert'],
    default => ['box' => 'border-brand-700 bg-brand-50 text-brand-900', 'icon' => 'bg-brand-100', 'role' => 'status'],
};
@endphp

{{-- A thick line down the left side, plus a thin border all round --}}
<div {{ $attributes->merge(['role' => $styles['role'], 'class' => 'flex gap-3 rounded-xl border border-s-[6px] p-4 text-base '.$styles['box']]) }}>
    {{-- The icon in a soft circle: a tick for success, a triangle for a warning, a cross for an error.
         aria-hidden because the words already say the same thing. --}}
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $styles['icon'] }}">
        <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            @if ($type === 'warning')
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z" />
            @elseif ($type === 'error')
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            @endif
        </svg>
    </span>

    <div class="min-w-0 space-y-1 pt-1">
        @if ($title)
            <p class="font-extrabold">{{ $title }}</p>
        @endif
        {{ $slot }}

        @isset($action)
            <div class="pt-2">{{ $action }}</div>
        @endisset
    </div>
</div>
