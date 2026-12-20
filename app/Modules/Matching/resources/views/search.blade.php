{{-- Issue #7: the "Find food" page. The search form at the top, then the results as a list
     and on a map. The map only shows an approximate area, never the exact pickup point. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Find food') }}</h1>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- The search form. It uses GET so the results page has its own web address.
                 Alpine handles the "Use my location" button. --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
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
                        <x-input-label for="postcode" :value="__('Postcode')" />
                        <div class="mt-1 flex flex-col sm:flex-row gap-3">
                            {{-- Typing a postcode clears the browser location, so the postcode is used --}}
                            <x-text-input id="postcode" name="postcode" type="text" class="block w-full sm:max-w-xs"
                                          x-ref="postcode" autocomplete="postal-code"
                                          x-on:input="$refs.latitude.value = ''; $refs.longitude.value = ''"
                                          :value="request('postcode')" />
                            <x-secondary-button type="button" x-on:click="useLocation()" x-bind:disabled="locating">
                                {{ __('Use my location') }}
                            </x-secondary-button>
                        </div>
                        {{-- Messages about the location are read out by screen readers --}}
                        <p class="mt-2 text-sm text-gray-700" aria-live="polite" x-text="message"></p>
                        <x-input-error class="mt-2" :messages="$errors->get('postcode')" />
                        <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
                    </div>

                    {{-- The radius, as radio buttons (easy to use with a keyboard). 2 km is picked if none chosen. --}}
                    <fieldset>
                        <legend class="block font-medium text-sm text-gray-700">{{ __('How far can you travel?') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach ($radiusOptions as $km)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                                    <input type="radio" name="radius" value="{{ $km }}"
                                           class="text-indigo-600 focus:ring-indigo-500"
                                           @checked((int) request('radius', 2) === $km)>
                                    {{ $km }} km
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('radius')" />
                    </fieldset>

                    {{-- Diets. Every diet ticked must be on the listing. --}}
                    <fieldset>
                        <legend class="block font-medium text-sm text-gray-700">{{ __('Diet') }}</legend>
                        <div class="mt-2 flex flex-wrap gap-4">
                            @foreach ($dietaryTags as $tag)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                                    <input type="checkbox" name="diets[]" value="{{ $tag->value }}"
                                           class="rounded text-indigo-600 focus:ring-indigo-500"
                                           @checked(in_array($tag->value, (array) request('diets', [])))>
                                    {{ $tag->label() }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('diets.*')" />
                    </fieldset>

                    {{-- Allergens to avoid --}}
                    <fieldset>
                        <legend class="block font-medium text-sm text-gray-700">{{ __('Hide food that contains') }}</legend>
                        <p class="mt-1 text-sm text-gray-600">{{ __('Food with unknown allergens is also hidden when you tick any of these.') }}</p>

                        {{-- If they agreed to use their allergy profile, say it's being used too --}}
                        @if ($profileAllergens !== [])
                            <p class="mt-1 text-sm text-gray-800">
                                {{ __('Your allergy profile is also used:') }}
                                {{ collect($profileAllergens)->map(fn ($value) => App\Support\Allergen::from($value)->label())->join(', ') }}.
                            </p>
                        @endif

                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                            @foreach ($allergens as $allergen)
                                <label class="inline-flex items-center gap-2 text-sm text-gray-800">
                                    <input type="checkbox" name="allergens[]" value="{{ $allergen->value }}"
                                           class="rounded text-indigo-600 focus:ring-indigo-500"
                                           @checked(in_array($allergen->value, (array) request('allergens', [])))>
                                    {{ $allergen->label() }}
                                </label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('allergens.*')" />
                    </fieldset>

                    {{-- The search button --}}
                    <x-primary-button>{{ __('Search') }}</x-primary-button>
                </form>
            </div>

            {{-- The results. Only shown after a search. --}}
            @if ($results !== null)
                <section aria-labelledby="results-heading" class="space-y-6">
                    <h2 id="results-heading" class="px-4 sm:px-0 text-lg font-semibold text-gray-800">
                        {{ trans_choice(':count result|:count results', $results->count()) }}
                    </h2>

                    {{-- The map. Leaflet (resources/js/search-map.js) draws it from the data below.
                         The data only has rounded positions, never the exact pickup points. --}}
                    @if ($results->isNotEmpty())
                        <div class="bg-white shadow sm:rounded-lg p-4">
                            <div id="search-map" class="h-72 sm:h-96 w-full rounded"
                                 role="region" aria-label="{{ __('Map of approximate pickup areas') }}"
                                 data-centre='@json($centre)' data-areas='@json($areas)'
                                 data-area-radius="{{ config('matching.area_radius_metres') }}"></div>
                            {{-- A short note so people know the circles aren't exact --}}
                            <p class="mt-2 text-sm text-gray-700">
                                {{ __('Circles show the approximate area only. The exact address is shown once your reservation is confirmed.') }}
                            </p>
                            {{-- The OpenStreetMap credit, also shown here in case the map doesn't load --}}
                            <p class="mt-1 text-xs text-gray-700">
                                {{ __('Map data') }} &copy; <a href="https://www.openstreetmap.org/copyright" class="underline focus:outline-none focus:ring-2 focus:ring-indigo-500">OpenStreetMap</a> {{ __('contributors') }}
                            </p>
                        </div>
                        @vite('resources/js/search-map.js')
                    @endif

                    {{-- The list, in ranked order --}}
                    @if ($results->isEmpty())
                        <p class="px-4 sm:px-0 text-gray-700">{{ __('No food found. Try a bigger distance or fewer filters.') }}</p>
                    @else
                        <ol class="space-y-4">
                            @foreach ($results as $listing)
                                <li class="p-4 bg-white shadow sm:rounded-lg space-y-2">
                                    {{-- The title links to the listing's own page --}}
                                    <h3 class="font-semibold text-gray-900">
                                        <a href="{{ route('listings.show', $listing) }}" class="underline hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                            {{ $listing->title }}
                                        </a>
                                    </h3>

                                    {{-- The warnings go first so nobody misses them --}}
                                    @if ($listing->hasUnknownAllergens())
                                        @include('listings::partials.unknown-allergens-warning')
                                    @endif
                                    @if ($listing->isPastBestBefore())
                                        @include('listings::partials.best-before-notice')
                                    @endif

                                    {{-- The main details --}}
                                    <dl class="grid grid-cols-2 sm:grid-cols-4 gap-x-4 gap-y-1 text-sm">
                                        <dt class="font-medium text-gray-700">{{ __('Distance') }}</dt>
                                        <dd class="text-gray-900">{{ __('About :km km', ['km' => number_format($listing->distance_m / 1000, 1)]) }}</dd>

                                        <dt class="font-medium text-gray-700">{{ $listing->date_type->label() }}</dt>
                                        <dd class="text-gray-900">{{ $listing->food_date->format('j F Y') }}</dd>

                                        <dt class="font-medium text-gray-700">{{ __('Portions') }}</dt>
                                        <dd class="text-gray-900">{{ $listing->portions }}</dd>

                                        <dt class="font-medium text-gray-700">{{ __('Postcode') }}</dt>
                                        <dd class="text-gray-900">{{ $listing->postcode }}</dd>

                                        <dt class="font-medium text-gray-700">{{ __('Diet') }}</dt>
                                        <dd class="text-gray-900">
                                            {{ collect($listing->dietary_tags)->map(fn ($value) => App\Support\DietaryTag::from($value)->label())->join(', ') ?: __('None') }}
                                        </dd>

                                        <dt class="font-medium text-gray-700">{{ __('Pickup') }}</dt>
                                        <dd class="text-gray-900">{{ $listing->pickup_starts_at->format('j M, H:i') }} {{ __('to') }} {{ $listing->pickup_ends_at->format('j M, H:i') }}</dd>
                                    </dl>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
