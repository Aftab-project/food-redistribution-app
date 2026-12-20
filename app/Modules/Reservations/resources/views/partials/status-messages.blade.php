{{-- Issue #8: the messages after reserving or changing a reservation, and any error. --}}
@php
    $messages = [
        'reservation-made' => __('Reserved. The donor will confirm, then you\'ll see the pickup address here.'),
        'reservation-confirmed' => __('Reservation confirmed. The recipient can now see the pickup address.'),
        'reservation-collected' => __('Marked as collected.'),
        'reservation-cancelled' => __('Reservation cancelled. The portions are back on the listing.'),
    ];
@endphp

@if (isset($messages[session('status')]))
    <p class="px-4 sm:px-0 text-sm text-green-700" role="status">{{ $messages[session('status')] }}</p>
@endif

@error('reservation')
    <p class="px-4 sm:px-0 text-sm text-red-700" role="alert">{{ $message }}</p>
@enderror
