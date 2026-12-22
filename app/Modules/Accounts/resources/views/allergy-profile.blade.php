{{-- Issue #5: the allergy profile page. People can tick their allergens and give consent,
     or withdraw consent to delete what they saved. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="shield-check">{{ __('Allergy profile') }}</x-slot>

    <div class="max-w-2xl space-y-6">
        {{-- Messages after saving or withdrawing.
             role="status" makes screen readers read them out. --}}
        @if (session('status') === 'allergy-profile-saved')
            <x-alert type="success">{{ __('Saved.') }}</x-alert>
        @elseif (session('status') === 'allergy-consent-withdrawn')
            <x-alert type="success">{{ __('Your allergy information has been deleted.') }}</x-alert>
        @endif

        {{-- The main box with the form --}}
        <x-card>
            {{-- A short explanation at the top --}}
            <p class="text-base text-gray-800">
                {{ __('This is optional. If you tell us your allergies, we can hide food that contains them when you search. The app works fully without it.') }}
            </p>

            {{-- If they've saved a profile, show when they gave consent --}}
            @if ($profile)
                <p class="mt-2 text-base text-gray-800">
                    {{ __('You gave consent on :date.', ['date' => $profile->consented_at->format('j F Y, H:i')]) }}
                </p>
            @endif

            {{-- The form. It sends the ticked boxes to be saved. --}}
            <form method="post" action="{{ route('allergy-profile.update') }}" class="mt-6 space-y-6">
                @csrf
                @method('put')

                {{-- The 14 allergen tick boxes, grouped together under one heading
                     so screen readers know they belong together. --}}
                <fieldset>
                    <legend class="block text-base font-bold text-gray-900">{{ __('Which of these are you allergic to?') }}</legend>

                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        {{-- One tick box for each allergen group.
                             A box is already ticked if they saved it before, or ticked it
                             before an error sent them back to the form. --}}
                        @foreach ($allergens as $allergen)
                            <x-label inline chip for="allergen_{{ $allergen->value }}">
                                <x-checkbox id="allergen_{{ $allergen->value }}" name="allergens[]" value="{{ $allergen->value }}"
                                            :checked="in_array($allergen->value, old('allergens', $profile?->allergens ?? []))" />
                                <span>{{ $allergen->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>

                    {{-- Error if they didn't tick any --}}
                    <x-input-error :messages="$errors->get('allergens')" class="mt-2" />
                </fieldset>

                {{-- The consent box. Nothing is saved unless this is ticked. --}}
                <div class="rounded-xl border-2 border-brand-200 bg-brand-50 p-4">
                    <x-label inline for="consent">
                        <x-checkbox id="consent" name="consent" value="1" />
                        <span>
                            {{ __('I agree to the app saving my allergy information. I understand that allergy information may count as health data under UK GDPR, that giving it is optional, and that it is only used to filter food listings for me. It is never shared outside the app. I can withdraw my consent at any time, and my allergy information will be deleted straight away.') }}
                        </span>
                    </x-label>

                    {{-- Error if they didn't tick the consent box --}}
                    <x-input-error :messages="$errors->get('consent')" class="mt-2" />
                </div>

                {{-- Save button --}}
                <x-button>{{ __('Save') }}</x-button>
            </form>
        </x-card>

        {{-- The withdraw box. It only shows if they have something saved.
             The red border shows it deletes something; the heading and button say so in words. --}}
        @if ($profile)
            <x-card class="border-2 border-red-200">
                <h2 class="text-xl font-extrabold text-gray-900">{{ __('Withdraw consent') }}</h2>

                <p class="mt-1 text-base text-gray-800">
                    {{ __('This deletes your saved allergy information straight away. Search will stop hiding food based on your allergies.') }}
                </p>

                {{-- A small form that asks for the allergy profile to be deleted --}}
                <form method="post" action="{{ route('allergy-profile.destroy') }}" class="mt-4">
                    @csrf
                    @method('delete')

                    <x-button variant="danger">{{ __('Withdraw consent and delete') }}</x-button>
                </form>
            </x-card>
        @endif
    </div>
</x-app-layout>
