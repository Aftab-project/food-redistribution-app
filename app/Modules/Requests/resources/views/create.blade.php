{{-- Issue #11: the "Ask for food" form. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="circle-plus">{{ __('Ask for food') }}</x-slot>

    {{-- The form, in two sections: what they need, and where and for how long --}}
    <x-card class="max-w-4xl">
        <form method="post" action="{{ route('requests.store') }}" class="space-y-8">
            @csrf

            <x-form-section :heading="__('What you need')">

            {{-- What they're looking for --}}
            <div>
                <x-label for="title" :value="__('What food are you looking for?')" />
                <p id="title-hint" class="mt-1 text-sm text-gray-700">{{ __('A few words, like "rice" or "baby food". You can post up to 5 requests a day.') }}</p>
                <x-input id="title" name="title" type="text" class="mt-1 w-full" maxlength="80" required
                         aria-describedby="title-hint" :value="old('title')" />
                <x-input-error class="mt-2" :messages="$errors->get('title')" />
            </div>

            {{-- Diets (optional). Matching food must have every diet they tick. --}}
            <fieldset>
                <legend class="block text-base font-bold text-gray-900">{{ __('Diet (optional)') }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($dietaryTags as $tag)
                        <x-label inline chip>
                            <x-checkbox name="dietary_tags[]" value="{{ $tag->value }}"
                                        :checked="in_array($tag->value, (array) old('dietary_tags', []))" />
                            <span>{{ $tag->label() }}</span>
                        </x-label>
                    @endforeach
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('dietary_tags.*')" />
            </fieldset>

            </x-form-section>

            <x-form-section :heading="__('Where and how long')" :hint="__('We match your request to food listed nearby until this date.')">
            {{-- The area. Only the first part of the postcode is shown to others. --}}
            <div>
                <x-label for="postcode" :value="__('Postcode')" />
                <p id="postcode-hint" class="mt-1 text-sm text-gray-700">{{ __('Others only see the first part, like "SW1A".') }}</p>
                <x-input id="postcode" name="postcode" type="text" class="mt-1 w-full sm:max-w-xs" required
                         autocomplete="postal-code" aria-describedby="postcode-hint" :value="old('postcode')" />
                <x-input-error class="mt-2" :messages="$errors->get('postcode')" />
            </div>

            {{-- The radius. 2 km is picked if none chosen. --}}
            <fieldset>
                <legend class="block text-base font-bold text-gray-900">{{ __('How far can you travel?') }}</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($radiusOptions as $km)
                        <x-label inline chip>
                            <x-checkbox type="radio" name="radius_km" value="{{ $km }}"
                                        :checked="(int) old('radius_km', 2) === $km" />
                            <span>{{ $km }} km</span>
                        </x-label>
                    @endforeach
                </div>
                <x-input-error class="mt-2" :messages="$errors->get('radius_km')" />
            </fieldset>

            {{-- The end date, at most 14 days away --}}
            <div>
                <x-label for="ends_on" :value="__('Open until')" />
                <p id="ends-on-hint" class="mt-1 text-sm text-gray-700">{{ __('Up to 14 days from today.') }}</p>
                <x-input id="ends_on" name="ends_on" type="date" class="mt-1" required
                         min="{{ today()->toDateString() }}" max="{{ $maxEndDate }}" aria-describedby="ends-on-hint"
                         :value="old('ends_on', today()->addDays(7)->toDateString())" />
                <x-input-error class="mt-2" :messages="$errors->get('ends_on')" />
            </div>

            </x-form-section>

            <div class="flex flex-wrap gap-3 border-t border-gray-200 pt-6">
                <x-button size="lg">{{ __('Post request') }}</x-button>
                <x-button variant="secondary" :href="route('requests.index')">{{ __('Cancel') }}</x-button>
            </div>
        </form>
    </x-card>
</x-app-layout>
