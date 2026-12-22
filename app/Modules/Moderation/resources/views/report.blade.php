{{-- Issue #12: the report form, the same for a listing, a listing photo or a request.
     $type is "listing", "photo" or "request", and $description says which one. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="shield-check">{{ __('Report this :type', ['type' => $type]) }}</x-slot>

    <div class="max-w-2xl space-y-6">
        <x-card class="space-y-6">
            {{-- What they're reporting --}}
            <p class="rounded-xl bg-gray-50 p-4 text-base text-gray-900">
                <span class="font-bold">{{ __('You\'re reporting:') }}</span> {{ $description }}
            </p>
            <p class="text-base text-gray-800">
                {{ __('A moderator will look at your report. The person who posted it won\'t be told who reported it.') }}
            </p>

            <form method="post" action="{{ $action }}" class="space-y-6">
                {{-- A hidden security token that stops other websites sending this form --}}
                @csrf

                {{-- The reason, as radio buttons in a group with its own heading --}}
                <fieldset>
                    <legend class="block text-base font-bold text-gray-900">{{ __('Why are you reporting it?') }}</legend>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach ($reasons as $reason)
                            <x-label inline chip>
                                <x-checkbox type="radio" name="reason" value="{{ $reason->value }}" :checked="old('reason') === $reason->value" />
                                <span>{{ $reason->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('reason')" />
                </fieldset>

                {{-- The optional note --}}
                <div>
                    <x-label for="note" :value="__('Anything else we should know? (optional)')" />
                    <x-textarea id="note" name="note" rows="4" maxlength="500" class="mt-1">{{ old('note') }}</x-textarea>
                    <x-input-error class="mt-2" :messages="$errors->get('note')" />
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-6">
                    <x-button>{{ __('Send report') }}</x-button>
                    <x-button variant="secondary" :href="$back">{{ __('Cancel') }}</x-button>
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
