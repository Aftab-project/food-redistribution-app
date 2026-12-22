{{-- A text box for forms (text, email, password, number, date and so on).
     It has a visible green ring when it has focus. Its grey border has a contrast of
     about 4.8:1 so the box is easy to see, and it turns red if aria-invalid="true". It always needs an x-label with a matching id. --}}
@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block min-h-11 rounded-xl border-gray-500 bg-white px-3 text-base text-gray-900 shadow-sm transition-colors hover:border-gray-700 focus:border-brand-700 focus:ring-2 focus:ring-brand-700 motion-reduce:transition-none aria-[invalid=true]:border-red-700']) }}>
