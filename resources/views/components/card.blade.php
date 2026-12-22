{{-- A white box with rounded corners and a soft shadow. Most page content sits in one.
     "as" lets me pick the HTML tag, for example "li" for an item in a list or "section".
     heading: an optional h2 at the top, so every card's title looks the same.
     description: an optional short line under the heading, saying what the card is for. --}}
@props(['as' => 'div', 'heading' => null, 'description' => null])

<{{ $as }} {{ $attributes->merge(['class' => 'block rounded-2xl bg-white p-5 shadow-sm ring-1 ring-black/5 sm:p-6']) }}>
    @if ($heading)
        <div class="mb-5 space-y-1">
            <h2 class="text-xl font-extrabold text-gray-900">{{ $heading }}</h2>
            @if ($description)
                <p class="max-w-prose text-base text-gray-700">{{ $description }}</p>
            @endif
        </div>
    @endif

    {{ $slot }}
</{{ $as }}>
