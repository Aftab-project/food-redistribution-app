{{-- Issue #11: the details of one request, used on the board for theirs and other people's.
     Only the area (the first part of the postcode) is shown. --}}
<h3 class="text-xl font-extrabold text-gray-900">{{ $foodRequest->title }}</h3>

<dl class="mt-2 grid gap-1 text-base text-gray-800 sm:grid-cols-3 sm:gap-4">
    <div>
        <dt class="inline font-bold">{{ __('Area:') }}</dt>
        <dd class="inline">{{ $foodRequest->area() }}, {{ __('within :km km', ['km' => $foodRequest->radius_km]) }}</dd>
    </div>
    <div>
        <dt class="inline font-bold">{{ __('Open until:') }}</dt>
        <dd class="inline">{{ $foodRequest->ends_on->format('j M Y') }}</dd>
    </div>
    <div>
        <dt class="inline font-bold">{{ __('Posted:') }}</dt>
        <dd class="inline">{{ $foodRequest->created_at->format('j M Y') }}</dd>
    </div>
</dl>

{{-- The diets they asked for, if any --}}
@if ($foodRequest->dietary_tags !== [])
    <ul class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Diets') }}">
        @foreach ($foodRequest->dietary_tags as $tag)
            <li><x-badge type="dietary">{{ App\Support\DietaryTag::from($tag)->label() }}</x-badge></li>
        @endforeach
    </ul>
@endif
