{{-- A bigger text box for longer text, like a listing's description. Same look as x-input. --}}
<textarea {{ $attributes->merge(['class' => 'block w-full rounded-xl border-gray-300 bg-white px-3 py-2 text-base text-gray-900 shadow-sm focus:border-brand-700 focus:ring-2 focus:ring-brand-700']) }}>{{ $slot }}</textarea>
