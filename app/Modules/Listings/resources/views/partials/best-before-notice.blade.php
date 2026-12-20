{{-- Issue #6: the notice shown when best-before food is past its date.
     It can still be listed, but people should know. --}}
<x-alert type="warning" :title="__('Past its best-before date')">
    <p>{{ __('The best-before date was :date. Food past its best-before date is usually safe to eat, but it may not be at its best quality.', ['date' => $listing->food_date->format('j F Y')]) }}</p>
</x-alert>
