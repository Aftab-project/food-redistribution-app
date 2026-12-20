{{-- A tick box, or a round radio button if I give it type="radio".
     It goes inside an x-label with "inline", so the whole line can be clicked or tapped. --}}
@php($isRadio = $attributes->get('type') === 'radio')

<input {{ $attributes->merge([
    'type' => 'checkbox',
    'class' => 'mt-0.5 h-5 w-5 shrink-0 border-gray-400 text-brand-800 focus:ring-2 focus:ring-brand-700 '.($isRadio ? 'rounded-full' : 'rounded'),
]) }}>
