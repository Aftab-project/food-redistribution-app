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
    <x-alert type="success">{{ $messages[session('status')] }}</x-alert>
@endif

@error('reservation')
    <x-alert type="error">{{ $message }}</x-alert>
@enderror
