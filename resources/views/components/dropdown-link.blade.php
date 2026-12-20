{{-- One link inside a drop-down menu. It came with Laravel Breeze. --}}
<a {{ $attributes->merge(['class' => 'flex min-h-11 w-full items-center px-4 text-start text-base text-gray-800 hover:bg-brand-50 hover:text-brand-900 focus:bg-brand-50']) }}>{{ $slot }}</a>
