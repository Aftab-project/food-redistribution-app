{{-- Issue #6: the warning shown wherever a listing's allergens are "unknown".
     role="alert" makes screen readers read it out. --}}
<div class="rounded-md border-2 border-red-700 bg-red-50 p-3 text-sm text-red-900" role="alert">
    <p class="font-semibold">{{ __('Warning: allergens unknown') }}</p>
    <p>{{ __('The donor doesn\'t know which allergens this food contains. Don\'t eat it if you have a food allergy or intolerance.') }}</p>
</div>
