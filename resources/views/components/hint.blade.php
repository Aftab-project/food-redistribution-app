{{-- A short help line under a form box, like "People can see your postcode area".
     Give it an id and put the same id in the box's aria-describedby, so screen readers
     read the hint out when the box gets focus. --}}
<p {{ $attributes->merge(['class' => 'mt-1 max-w-prose text-sm text-gray-700']) }}>{{ $slot }}</p>
