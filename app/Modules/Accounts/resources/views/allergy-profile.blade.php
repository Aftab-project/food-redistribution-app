{{-- Issue #5: the allergy profile page. People can tick their allergens and give consent,
     or withdraw consent to delete what they saved. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Allergy profile') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- The main box with the form --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">

                    {{-- Messages after saving or withdrawing.
                         role="status" makes screen readers read them out. --}}
                    @if (session('status') === 'allergy-profile-saved')
                        <p class="mb-4 text-sm text-green-700" role="status">{{ __('Saved.') }}</p>
                    @elseif (session('status') === 'allergy-consent-withdrawn')
                        <p class="mb-4 text-sm text-green-700" role="status">{{ __('Your allergy information has been deleted.') }}</p>
                    @endif

                    {{-- A short explanation at the top --}}
                    <p class="text-sm text-gray-600">
                        {{ __('This is optional. If you tell us your allergies, we can hide food that contains them when you search. The app works fully without it.') }}
                    </p>

                    {{-- If they've saved a profile, show when they gave consent --}}
                    @if ($profile)
                        <p class="mt-2 text-sm text-gray-600">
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
                            <legend class="block font-medium text-sm text-gray-700">{{ __('Which of these are you allergic to?') }}</legend>

                            <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                {{-- One tick box for each allergen group.
                                     A box is already ticked if they saved it before, or ticked it
                                     before an error sent them back to the form. --}}
                                @foreach ($allergens as $allergen)
                                    <label for="allergen_{{ $allergen->value }}" class="flex items-center">
                                        <input id="allergen_{{ $allergen->value }}" type="checkbox" name="allergens[]" value="{{ $allergen->value }}"
                                               class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                               @checked(in_array($allergen->value, old('allergens', $profile?->allergens ?? [])))>
                                        <span class="ms-2 text-sm text-gray-700">{{ $allergen->label() }}</span>
                                    </label>
                                @endforeach
                            </div>

                            {{-- Error if they didn't tick any --}}
                            <x-input-error :messages="$errors->get('allergens')" class="mt-2" />
                        </fieldset>

                        {{-- The consent box. Nothing is saved unless this is ticked. --}}
                        <div>
                            <label for="consent" class="flex items-start">
                                <input id="consent" type="checkbox" name="consent" value="1"
                                       class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="ms-2 text-sm text-gray-700">
                                    {{ __('I agree to the app saving my allergy information. I understand that allergy information may count as health data under UK GDPR, that giving it is optional, and that it is only used to filter food listings for me. It is never shared outside the app. I can withdraw my consent at any time, and my allergy information will be deleted straight away.') }}
                                </span>
                            </label>

                            {{-- Error if they didn't tick the consent box --}}
                            <x-input-error :messages="$errors->get('consent')" class="mt-2" />
                        </div>

                        {{-- Save button --}}
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                    </form>
                </div>
            </div>

            {{-- The withdraw box. It only shows if they have something saved. --}}
            @if ($profile)
                <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                    <div class="max-w-xl">
                        <h2 class="text-lg font-medium text-gray-900">{{ __('Withdraw consent') }}</h2>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('This deletes your saved allergy information straight away. Search will stop hiding food based on your allergies.') }}
                        </p>

                        {{-- A small form that asks for the allergy profile to be deleted --}}
                        <form method="post" action="{{ route('allergy-profile.destroy') }}" class="mt-4">
                            @csrf
                            @method('delete')

                            <x-danger-button>{{ __('Withdraw consent and delete') }}</x-danger-button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
