{{-- A white box with rounded corners and a soft shadow. Most page content sits in one.
     "as" lets me pick the HTML tag, for example "li" for an item in a list or "section". --}}
@props(['as' => 'div'])

<{{ $as }} {{ $attributes->merge(['class' => 'block rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-6']) }}>
    {{ $slot }}
</{{ $as }}>
