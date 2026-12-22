{{-- A drop-down list for forms. Same look as x-input. The options go inside it. --}}
<select {{ $attributes->merge(['class' => 'block min-h-11 rounded-xl border-gray-500 bg-white ps-3 pe-10 text-base text-gray-900 shadow-sm transition-colors hover:border-gray-700 focus:border-brand-700 focus:ring-2 focus:ring-brand-700 motion-reduce:transition-none aria-[invalid=true]:border-red-700']) }}>
    {{ $slot }}
</select>
