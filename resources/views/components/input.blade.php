{{-- A text box for forms (text, email, password, number, date and so on).
     It has a visible green ring when it has focus. It always needs an x-label with a matching id. --}}
@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'block min-h-11 rounded-xl border-gray-300 bg-white px-3 text-base text-gray-900 shadow-sm focus:border-brand-700 focus:ring-2 focus:ring-brand-700']) }}>
