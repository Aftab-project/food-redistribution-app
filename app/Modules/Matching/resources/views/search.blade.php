{{-- Issue #7: the "Find food" page. The search form at the top, then the results as a list
     and on a map. The map only shows an approximate area, never the exact pickup point. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="search" :description="__('Search for food near you. Hide anything with allergens you avoid or the wrong diet.')">{{ __('Find food') }}</x-slot>

    <div class="space-y-6">

        {{-- The search form. It uses GET so the results page has its own web address.
             Alpine handles the "Use my location" button. --}}
        <x-card>
            <form method="get" action="{{ route('search.results') }}" class="space-y-8"
                  x-data="{
                      locating: false,
                      message: '',
                      {{-- Ask the browser where they are, then fill in the hidden boxes and search --}}
                      useLocation() {
                          if (! navigator.geolocation) {
                              this.message = @js(__('Your browser can\'t share your location. Enter a postcode instead.'));
                              return;
                          }
                          this.locating = true;
                          this.message = @js(__('Finding your location…'));
                          navigator.geolocation.getCurrentPosition(
                              (position) => {
                                  $refs.latitude.value = position.coords.latitude;
                                  $refs.longitude.value = position.coords.longitude;
                                  $refs.postcode.value = '';
                                  $el.submit();
                              },
                              () => {
                                  this.locating = false;
                                  this.message = @js(__('We couldn\'t get your location. Enter a postcode instead.'));
                              },
                          );
                      },
                  }">

                {{-- The browser location. Empty unless they used "Use my location". --}}
                <input type="hidden" name="latitude" x-ref="latitude" value="{{ request('latitude') }}">
                <input type="hidden" name="longitude" x-ref="longitude" value="{{ request('longitude') }}">

                {{-- The form is in three sections: where, diet, and allergens to hide --}}
                <x-form-section :heading="__('Where')" :hint="__('A postcode, or let your browser share your location.')">
                {{-- The postcode box, and the "Use my location" button next to it --}}
                <div>
                    <x-label for="postcode" :value="__('Postcode')" />
                    <div class="mt-1 flex flex-col sm:flex-row gap-3">
                        {{-- Typing a postcode clears the browser location, so the postcode is used --}}
                        <x-input id="postcode" name="postcode" type="text" class="w-full sm:max-w-xs"
                                      x-ref="postcode" autocomplete="postal-code"
                                      x-on:input="$refs.latitude.value = ''; $refs.longitude.value = ''"
                                      :value="request('postcode')" />
                        <x-button variant="secondary" type="button" x-on:click="useLocation()" x-bind:disabled="locating">
                            <x-icon name="map-pin" class="h-5 w-5" />
                            {{ __('Use my location') }}
                        </x-button>
                    </div>
                    {{-- Messages about the location are read out by screen readers --}}
                    <p class="mt-2 text-base text-gray-800" aria-live="polite" x-text="message"></p>
                    <x-input-error class="mt-2" :messages="$errors->get('postcode')" />
                    <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                </div>

                {{-- The radius, as radio buttons (easy to use with a keyboard). 2 km is picked if none chosen. --}}
                <fieldset>
                    <legend class="block text-base font-bold text-gray-900">{{ __('How far can you travel?') }}</legend>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($radiusOptions as $km)
                            <x-label inline chip>
                                <x-checkbox type="radio" name="radius" value="{{ $km }}"
                                            :checked="(int) request('radius', 2) === $km" />
                                <span>{{ $km }} km</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('radius')" />
                </fieldset>

                </x-form-section>

                <x-form-section :heading="__('Diet')" :hint="__('Only show food with every diet you tick.')">
                {{-- Diets. Every diet ticked must be on the listing. --}}
                <fieldset>
                    {{-- The section heading already says "Diet", so the legend is for screen readers only --}}
                    <legend class="sr-only">{{ __('Diet') }}</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($dietaryTags as $tag)
                            <x-label inline chip>
                                <x-checkbox name="diets[]" value="{{ $tag->value }}"
                                            :checked="in_array($tag->value, (array) request('diets', []))" />
                                <span>{{ $tag->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('diets.*')" />
                </fieldset>

                </x-form-section>

                <x-form-section :heading="__('Allergens')">
                {{-- Allergens to avoid --}}
                <fieldset>
                    <legend class="block text-base font-bold text-gray-900">{{ __('Hide food that contains') }}</legend>
                    <p class="mt-1 text-sm text-gray-700">{{ __('Food with unknown allergens is also hidden when you tick any of these.') }}</p>

                    {{-- If they agreed to use their allergy profile, say it's being used too --}}
                    @if ($profileAllergens !== [])
                        <p class="mt-2 rounded-xl bg-brand-50 p-3 text-base text-brand-900">
                            {{ __('Your allergy profile is also used:') }}
                            {{ collect($profileAllergens)->map(fn ($value) => App\Support\Allergen::from($value)->label())->join(', ') }}.
                        </p>
                    @endif

                    {{-- The 14 allergen chips, in a "Hide allergens" part that opens and closes.
                         <details> and <summary> work with the keyboard (Tab, then Enter or Space) and
                         without JavaScript. It starts open if any allergen is ticked or has an error.
                         The summary says how many are ticked. The number comes from the page, and
                         Alpine keeps it up to date as boxes are ticked. --}}
                    @php($tickedCount = count((array) request('allergens', [])))
                    <details class="group mt-3 rounded-xl border border-gray-300 bg-white"
                             @if ($tickedCount > 0 || $errors->has('allergens.*')) open @endif
                             x-data="{ ticked: {{ $tickedCount }} }"
                             x-on:change="ticked = $el.querySelectorAll('input:checked').length">
                        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 py-2 font-bold text-brand-900 hover:bg-brand-50 [&::-webkit-details-marker]:hidden">
                            <span>
                                {{ __('Hide allergens') }}
                                <span class="font-semibold text-gray-700">(<span x-text="ticked">{{ $tickedCount }}</span> {{ __('ticked') }})</span>
                            </span>
                            {{-- An arrow that turns when it's open. Decoration only: the browser tells
                                 screen readers whether it's open or closed. --}}
                            <svg aria-hidden="true" class="h-5 w-5 shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </summary>

                        <div class="grid grid-cols-1 gap-2 border-t border-gray-200 p-4 sm:grid-cols-2">
                            @foreach ($allergens as $allergen)
                                <x-label inline chip>
                                    <x-checkbox name="allergens[]" value="{{ $allergen->value }}"
                                                :checked="in_array($allergen->value, (array) request('allergens', []))" />
                                    <span>{{ $allergen->label() }}</span>
                                </x-label>
                            @endforeach
                        </div>
                    </details>
                    <x-input-error class="mt-2" :messages="$errors->get('allergens.*')" />
                </fieldset>

                </x-form-section>

                {{-- The search button --}}
                <div class="border-t border-gray-200 pt-6">
                    <x-button variant="primary" size="lg" class="w-full sm:w-auto">
                        <x-icon name="search" class="h-5 w-5" />
                        {{ __('Search') }}
                    </x-button>
                </div>
            </form>
        </x-card>

        {{-- The results. Only shown after a search. --}}
        @if ($results !== null)
            <section aria-labelledby="results-heading" class="space-y-6">
                <h2 id="results-heading" class="text-2xl font-extrabold text-gray-900">
                    {{ trans_choice(':count result|:count results', $results->count()) }}
                </h2>

                {{-- The map and the list. On phones the map comes first; on big screens the list is
                     on the left and the map stays in view on the right as you scroll. --}}
                <div class="grid items-start gap-6 lg:grid-cols-5">
                {{-- The map. Leaflet (resources/js/search-map.js) draws it from the data below.
                     The data only has rounded positions, never the exact pickup points. --}}
                @if ($results->isNotEmpty())
                    {{-- p-0 and overflow-hidden let the map fill the card from edge to edge --}}
                    <x-card class="overflow-hidden !p-0 lg:sticky lg:top-6 lg:order-last lg:col-span-2">
                        <div id="search-map" class="h-72 w-full sm:h-96"
                             role="region" aria-label="{{ __('Map of approximate pickup areas') }}"
                             data-centre='@json($centre)' data-areas='@json($areas)'
                             data-area-radius="{{ config('matching.area_radius_metres') }}"></div>
                        {{-- The notes under the map get their own padding, as the card has none --}}
                        <div class="space-y-1 px-5 py-4 sm:px-6">
                            {{-- A short note so people know the circles aren't exact --}}
                            <p class="text-base text-gray-800">
                                {{ __('Circles show the approximate area only. The exact address is shown once your reservation is confirmed.') }}
                            </p>
                            {{-- The OpenStreetMap credit, also shown here in case the map doesn't load --}}
                            <p class="text-xs text-gray-700">
                                {{ __('Map data') }} &copy; <a href="https://www.openstreetmap.org/copyright" class="font-semibold text-brand-900 underline">OpenStreetMap</a> {{ __('contributors') }}
                            </p>
                        </div>
                    </x-card>
                    @vite('resources/js/search-map.js')
                @endif

                {{-- The list, in ranked order --}}
                @if ($results->isEmpty())
                    <x-empty-state class="lg:col-span-5">{{ __('No food found. Try a bigger distance or fewer filters.') }}</x-empty-state>
                @else
                    <ol class="space-y-5 lg:col-span-3">
                        @foreach ($results as $listing)
                            {{-- Each result as a card, with the distance shown --}}
                            <li>
                                <x-listing-card :listing="$listing" show-distance />
                            </li>
                        @endforeach
                    </ol>
                @endif
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
