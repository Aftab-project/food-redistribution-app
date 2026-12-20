{{-- Issue #7: the "Find food" page. The search form at the top, then the results as a list
     and on a map. The map only shows an approximate area, never the exact pickup point. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="search">{{ __('Find food') }}</x-slot>

    <div class="space-y-6">

        {{-- The search form. It uses GET so the results page has its own web address.
             Alpine handles the "Use my location" button. --}}
        <x-card>
            <form method="get" action="{{ route('search.results') }}" class="space-y-6"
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
                    <div class="mt-1 flex flex-wrap gap-x-6">
                        @foreach ($radiusOptions as $km)
                            <x-label inline>
                                <x-checkbox type="radio" name="radius" value="{{ $km }}"
                                            :checked="(int) request('radius', 2) === $km" />
                                <span>{{ $km }} km</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('radius')" />
                </fieldset>

                {{-- Diets. Every diet ticked must be on the listing. --}}
                <fieldset>
                    <legend class="block text-base font-bold text-gray-900">{{ __('Diet') }}</legend>
                    <div class="mt-1 flex flex-wrap gap-x-6">
                        @foreach ($dietaryTags as $tag)
                            <x-label inline>
                                <x-checkbox name="diets[]" value="{{ $tag->value }}"
                                            :checked="in_array($tag->value, (array) request('diets', []))" />
                                <span>{{ $tag->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('diets.*')" />
                </fieldset>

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

                    <div class="mt-1 grid grid-cols-1 gap-x-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($allergens as $allergen)
                            <x-label inline>
                                <x-checkbox name="allergens[]" value="{{ $allergen->value }}"
                                            :checked="in_array($allergen->value, (array) request('allergens', []))" />
                                <span>{{ $allergen->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('allergens.*')" />
                </fieldset>

                {{-- The search button --}}
                <x-button class="w-full sm:w-auto">{{ __('Search') }}</x-button>
            </form>
        </x-card>

        {{-- The results. Only shown after a search. --}}
        @if ($results !== null)
            <section aria-labelledby="results-heading" class="space-y-6">
                <h2 id="results-heading" class="text-2xl font-extrabold text-gray-900">
                    {{ trans_choice(':count result|:count results', $results->count()) }}
                </h2>

                {{-- The map. Leaflet (resources/js/search-map.js) draws it from the data below.
                     The data only has rounded positions, never the exact pickup points. --}}
                @if ($results->isNotEmpty())
                    <x-card>
                        <div id="search-map" class="h-72 sm:h-96 w-full rounded-xl"
                             role="region" aria-label="{{ __('Map of approximate pickup areas') }}"
                             data-centre='@json($centre)' data-areas='@json($areas)'
                             data-area-radius="{{ config('matching.area_radius_metres') }}"></div>
                        {{-- A short note so people know the circles aren't exact --}}
                        <p class="mt-3 text-base text-gray-800">
                            {{ __('Circles show the approximate area only. The exact address is shown once your reservation is confirmed.') }}
                        </p>
                        {{-- The OpenStreetMap credit, also shown here in case the map doesn't load --}}
                        <p class="mt-1 text-xs text-gray-700">
                            {{ __('Map data') }} &copy; <a href="https://www.openstreetmap.org/copyright" class="font-semibold text-brand-900 underline">OpenStreetMap</a> {{ __('contributors') }}
                        </p>
                    </x-card>
                    @vite('resources/js/search-map.js')
                @endif

                {{-- The list, in ranked order --}}
                @if ($results->isEmpty())
                    <x-empty-state>{{ __('No food found. Try a bigger distance or fewer filters.') }}</x-empty-state>
                @else
                    <ol class="space-y-4">
                        @foreach ($results as $listing)
                            {{-- Each result as a card, with the distance shown --}}
                            <li>
                                <x-listing-card :listing="$listing" show-distance />
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
