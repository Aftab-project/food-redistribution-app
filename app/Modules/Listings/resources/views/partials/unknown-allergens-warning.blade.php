{{-- Issue #6: the warning shown wherever a listing's allergens are "unknown".
     role="alert" makes screen readers read it out. It's red, with an icon and the word "Warning". --}}
<x-alert type="error" role="alert" :title="__('Warning: allergens unknown')">
    <p>{{ __('The donor doesn\'t know which allergens this food contains. Don\'t eat it if you have a food allergy or intolerance.') }}</p>
</x-alert>
