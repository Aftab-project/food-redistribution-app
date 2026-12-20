{{-- Issue #6: the notice shown when best-before food is past its date.
     It can still be listed, but people should know. --}}
<div class="rounded-md border-2 border-amber-600 bg-amber-50 p-3 text-sm text-amber-900" role="note">
    <p class="font-semibold">{{ __('Past its best-before date') }}</p>
    <p>{{ __('The best-before date was :date. Food past its best-before date is usually safe to eat, but it may not be at its best quality.', ['date' => $listing->food_date->format('j F Y')]) }}</p>
</div>
