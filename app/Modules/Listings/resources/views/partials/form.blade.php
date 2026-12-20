{{-- Issue #6: the listing form, shared by the "List food" and "Edit listing" pages.
     $listing is empty on the "List food" page and filled in on the edit page.
     old() puts back what they typed if the form is sent back with an error. --}}
@csrf

{{-- Title --}}
<div>
    <x-input-label for="title" :value="__('Title')" />
    <x-text-input id="title" name="title" type="text" class="mt-1 block w-full" maxlength="100" required
                  :value="old('title', $listing?->title)" />
    <x-input-error :messages="$errors->get('title')" class="mt-2" />
</div>

{{-- Description --}}
<div>
    <x-input-label for="description" :value="__('Description')" />
    <textarea id="description" name="description" rows="4" maxlength="2000" required
              class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('description', $listing?->description) }}</textarea>
    <x-input-error :messages="$errors->get('description')" class="mt-2" />
</div>

{{-- Portions --}}
<div>
    <x-input-label for="portions" :value="__('Number of portions')" />
    <x-text-input id="portions" name="portions" type="number" min="1" max="1000" class="mt-1 block w-32" required
                  :value="old('portions', $listing?->portions)" />
    <x-input-error :messages="$errors->get('portions')" class="mt-2" />
</div>

{{-- Date type: use-by or best-before. Grouped so screen readers know they go together. --}}
<fieldset>
    <legend class="block font-medium text-sm text-gray-700">{{ __('Which date is on the food?') }}</legend>
    <div class="mt-2 space-y-1">
        @foreach ($dateTypes as $dateType)
            <label for="date_type_{{ $dateType->value }}" class="flex items-center">
                <input id="date_type_{{ $dateType->value }}" type="radio" name="date_type" value="{{ $dateType->value }}" required
                       class="border-gray-300 text-indigo-600 focus:ring-indigo-500"
                       @checked(old('date_type', $listing?->date_type?->value) === $dateType->value)>
                <span class="ms-2 text-sm text-gray-700">{{ $dateType->label() }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('date_type')" class="mt-2" />
</fieldset>

{{-- The date itself --}}
<div>
    <x-input-label for="food_date" :value="__('Date on the food')" />
    <x-text-input id="food_date" name="food_date" type="date" class="mt-1 block" required
                  :value="old('food_date', $listing?->food_date?->format('Y-m-d'))" />
    <p class="mt-1 text-sm text-gray-600">{{ __('Food past its use-by date can\'t be listed. Food past its best-before date can, and we\'ll show a notice.') }}</p>
    <x-input-error :messages="$errors->get('food_date')" class="mt-2" />
</div>

{{-- Allergens. Alpine remembers which option is picked, so the 14 tick boxes
     only show when they choose "It contains some of the 14 allergens". --}}
<fieldset x-data="{ status: @js(old('allergen_status', $listing?->allergen_status?->value)) }">
    <legend class="block font-medium text-sm text-gray-700">{{ __('Allergens') }}</legend>
    <div class="mt-2 space-y-1">
        @foreach ($allergenStatuses as $status)
            <label for="allergen_status_{{ $status->value }}" class="flex items-center">
                <input id="allergen_status_{{ $status->value }}" type="radio" name="allergen_status" value="{{ $status->value }}" required
                       x-model="status"
                       class="border-gray-300 text-indigo-600 focus:ring-indigo-500"
                       @checked(old('allergen_status', $listing?->allergen_status?->value) === $status->value)>
                <span class="ms-2 text-sm text-gray-700">{{ $status->label() }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('allergen_status')" class="mt-2" />

    {{-- The 14 allergen groups. Only shown for "It contains some". --}}
    <div x-show="status === 'contains'" class="mt-3">
        <p class="text-sm text-gray-700">{{ __('Tick every allergen it contains:') }}</p>
        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
            @foreach ($allergens as $allergen)
                <label for="allergen_{{ $allergen->value }}" class="flex items-center">
                    {{-- :disabled stops hidden boxes being sent if they switch to another option --}}
                    <input id="allergen_{{ $allergen->value }}" type="checkbox" name="allergens[]" value="{{ $allergen->value }}"
                           :disabled="status !== 'contains'"
                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                           @checked(in_array($allergen->value, old('allergens', $listing?->allergens ?? [])))>
                    <span class="ms-2 text-sm text-gray-700">{{ $allergen->label() }}</span>
                </label>
            @endforeach
        </div>
    </div>
    <x-input-error :messages="$errors->get('allergens')" class="mt-2" />
    <x-input-error :messages="$errors->get('allergens.*')" class="mt-2" />

    {{-- A warning straight away if they pick "I don't know" --}}
    <div x-show="status === 'unknown'" class="mt-3">
        <p class="text-sm text-red-900">{{ __('People will see a clear warning that the allergens are unknown.') }}</p>
    </div>
</fieldset>

{{-- Dietary tags (optional) --}}
<fieldset>
    <legend class="block font-medium text-sm text-gray-700">{{ __('Dietary tags (optional)') }}</legend>
    <div class="mt-2 flex flex-wrap gap-4">
        @foreach ($dietaryTags as $tag)
            <label for="dietary_{{ $tag->value }}" class="flex items-center">
                <input id="dietary_{{ $tag->value }}" type="checkbox" name="dietary_tags[]" value="{{ $tag->value }}"
                       class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                       @checked(in_array($tag->value, old('dietary_tags', $listing?->dietary_tags ?? [])))>
                <span class="ms-2 text-sm text-gray-700">{{ $tag->label() }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('dietary_tags.*')" class="mt-2" />
</fieldset>

{{-- Pickup window: start and end --}}
<fieldset>
    <legend class="block font-medium text-sm text-gray-700">{{ __('Pickup window') }}</legend>
    <div class="mt-2 flex flex-wrap gap-4">
        <div>
            <x-input-label for="pickup_starts_at" :value="__('From')" />
            <x-text-input id="pickup_starts_at" name="pickup_starts_at" type="datetime-local" class="mt-1 block" required
                          :value="old('pickup_starts_at', $listing?->pickup_starts_at?->format('Y-m-d\TH:i'))" />
            <x-input-error :messages="$errors->get('pickup_starts_at')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="pickup_ends_at" :value="__('Until')" />
            <x-text-input id="pickup_ends_at" name="pickup_ends_at" type="datetime-local" class="mt-1 block" required
                          :value="old('pickup_ends_at', $listing?->pickup_ends_at?->format('Y-m-d\TH:i'))" />
            <x-input-error :messages="$errors->get('pickup_ends_at')" class="mt-2" />
        </div>
    </div>
</fieldset>

{{-- Postcode --}}
<div>
    <x-input-label for="postcode" :value="__('Postcode')" />
    <x-text-input id="postcode" name="postcode" type="text" class="mt-1 block w-40" maxlength="10" required autocomplete="postal-code"
                  :value="old('postcode', $listing?->postcode)" />
    <p class="mt-1 text-sm text-gray-600">{{ __('People can see your postcode area on the listing.') }}</p>
    <x-input-error :messages="$errors->get('postcode')" class="mt-2" />
</div>

{{-- The exact pickup address. Kept private. --}}
<div>
    <x-input-label for="pickup_address" :value="__('Exact pickup address')" />
    <x-text-input id="pickup_address" name="pickup_address" type="text" class="mt-1 block w-full" maxlength="255" required autocomplete="street-address"
                  :value="old('pickup_address', $listing?->pickup_address)" />
    <p class="mt-1 text-sm text-gray-600">{{ __('This stays private. Only the person whose reservation you confirm will see it.') }}</p>
    <x-input-error :messages="$errors->get('pickup_address')" class="mt-2" />
</div>

{{-- The declaration. Only individuals see it; food businesses don't need it. --}}
@if (auth()->user()->role === App\Modules\Accounts\Enums\Role::Individual)
    <div>
        <label for="sealed_declaration" class="flex items-start">
            <input id="sealed_declaration" type="checkbox" name="sealed_declaration" value="1" required
                   class="mt-1 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
            <span class="ms-2 text-sm text-gray-700">
                {{ __('I confirm this food is sealed packaged food or whole raw produce (like fruit and vegetables). It is not home-cooked.') }}
            </span>
        </label>
        <x-input-error :messages="$errors->get('sealed_declaration')" class="mt-2" />
    </div>
@endif
