{{-- One titled part of a long form, like "About the food" or "Pickup".
     It splits a long form into small steps, so it feels easier to fill in.
     heading: the title of the section (an h2).
     hint: an optional line under the title saying what this part is for.
     On bigger screens the title sits on the left and the boxes on the right.
     Each section after the first has a thin line above it. --}}
@props(['heading', 'hint' => null])

<section {{ $attributes->merge(['class' => 'grid gap-4 border-t border-gray-200 pt-6 first-of-type:border-t-0 first-of-type:pt-0 md:grid-cols-3 md:gap-8']) }}>
    <div class="space-y-1">
        <h2 class="text-lg font-extrabold text-gray-900">{{ $heading }}</h2>
        @if ($hint)
            <p class="text-sm text-gray-700">{{ $hint }}</p>
        @endif
    </div>

    <div class="space-y-6 md:col-span-2">
        {{ $slot }}
    </div>
</section>
