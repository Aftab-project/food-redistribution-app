{{-- Issue #7: the "Find food" page. A compact search bar at the top with a Filters panel, then the
     listings as a grid of cards. Before a postcode is entered it shows every available listing,
     newest first, with no distances. After a search the results can also be shown on a map,
     which only shows an approximate area, never the exact pickup point. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="search" :description="__('Browse food near you. Hide anything with allergens you avoid or the wrong diet.')">{{ __('Find food') }}</x-slot>

    @php
        // How many filters are ticked, for the number on the Filters button.
        $tickedDiets = (array) request('diets', []);
        $tickedAllergens = (array) request('allergens', []);
        $filterCount = count($tickedDiets) + count($tickedAllergens);
        // The panel starts open if one of the filters has an error, so the message can be seen.
        $filtersOpen = $errors->has('diets.*') || $errors->has('allergens.*');
        // The radius picked. 2 km if none was chosen.
        $radius = (int) request('radius', 2);
    @endphp

    <div class="space-y-8">

        {{-- The search bar. It uses GET so the results page has its own web address.
             Alpine handles "Use my location", the Filters panel and its number. --}}
        <form id="find-food" method="get" action="{{ route('search.results') }}"
              class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-gray-200 sm:p-5"
              x-data="{
                  locating: false,
                  message: '',
                  filtersOpen: @js($filtersOpen),
                  filterCount: {{ $filterCount }},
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
                  {{-- Count the ticked boxes in the Filters panel --}}
                  countFilters() {
                      this.filterCount = $refs.filters.querySelectorAll('input:checked').length;
                  },
                  {{-- Untick every filter --}}
                  clearFilters() {
                      $refs.filters.querySelectorAll('input:checked').forEach((box) => box.checked = false);
                      this.countFilters();
                  },
                  {{-- With a postcode or location, the filters are used in a search.
                       Without one, they're used to browse every listing. --}}
                  filtersAction() {
                      return ($refs.postcode.value.trim() || $refs.latitude.value)
                          ? @js(route('search.results'))
                          : @js(route('search.index'));
                  },
              }">

            {{-- The browser location. Empty unless they used "Use my location". --}}
            <input type="hidden" name="latitude" x-ref="latitude" value="{{ request('latitude') }}">
            <input type="hidden" name="longitude" x-ref="longitude" value="{{ request('longitude') }}">

            {{-- Keep the sort order when they search again --}}
            <input type="hidden" name="sort" value="{{ $sort->value }}">

            {{-- The bar. On phones the postcode box is full width, with the buttons in two rows
                 of two under it. From tablets up everything is on one line. --}}
            <div class="grid grid-cols-2 items-end gap-3 md:flex">
                {{-- The postcode box. Typing a postcode clears the browser location, so the postcode is used. --}}
                <div class="col-span-2 md:min-w-0 md:flex-1">
                    <x-label for="postcode" :value="__('Postcode')" />
                    <x-input id="postcode" name="postcode" type="text" class="mt-1 w-full"
                             x-ref="postcode" autocomplete="postal-code"
                             x-on:input="$refs.latitude.value = ''; $refs.longitude.value = ''"
                             :value="$postcode" />
                </div>

                <x-button variant="secondary" type="button" class="col-span-2 sm:col-span-1" x-on:click="useLocation()" x-bind:disabled="locating">
                    <x-icon name="locate" class="h-5 w-5" />
                    {{ __('Use my location') }}
                </x-button>

                {{-- How far they can travel: 1, 2, 5 or 10 km --}}
                <div class="col-span-2 sm:col-span-1 md:w-32">
                    <x-label for="radius" :value="__('Distance')" />
                    <select id="radius" name="radius"
                            class="mt-1 block min-h-11 w-full rounded-xl border-gray-500 bg-white text-base text-gray-900 shadow-sm hover:border-gray-700 focus:border-brand-700 focus:ring-2 focus:ring-brand-700">
                        @foreach ($radiusOptions as $km)
                            <option value="{{ $km }}" @selected($radius === $km)>{{ __('Within :km km', ['km' => $km]) }}</option>
                        @endforeach
                    </select>
                </div>

                <x-button variant="primary">
                    <x-icon name="search" class="h-5 w-5" />
                    {{ __('Search') }}
                </x-button>

                {{-- Opens and closes the Filters panel. aria-expanded tells screen readers if it's open.
                     The number says how many filters are ticked (it's hidden when there are none). --}}
                <x-button variant="secondary" type="button" aria-controls="filters-panel"
                          x-bind:aria-expanded="filtersOpen.toString()" aria-expanded="{{ $filtersOpen ? 'true' : 'false' }}"
                          x-on:click="filtersOpen = ! filtersOpen">
                    <x-icon name="sliders" class="h-5 w-5" />
                    {{ __('Filters') }}
                    <span x-show="filterCount > 0" @if ($filterCount === 0) style="display: none" @endif
                          class="inline-flex min-w-6 items-center justify-center rounded-full bg-brand-800 px-1.5 text-sm text-white">
                        <span x-text="filterCount">{{ $filterCount }}</span>
                        <span class="sr-only">{{ __('ticked') }}</span>
                    </span>
                </x-button>
            </div>

            {{-- Messages about the location are read out by screen readers --}}
            <p class="mt-2 text-base text-gray-800 empty:hidden" aria-live="polite" x-text="message"></p>
            <x-input-error class="mt-2" :messages="$errors->get('postcode')" />
            <x-input-error class="mt-2" :messages="$errors->get('latitude')" />
            <x-input-error class="mt-2" :messages="$errors->get('radius')" />

            {{-- The Filters panel: diets and allergens to hide. It's hidden until the Filters button
                 is pressed. If it's closed when the page loads, it's hidden straight away
                 so it doesn't flash open before Alpine starts. --}}
            <div id="filters-panel" x-ref="filters" x-show="filtersOpen" x-on:change="countFilters()"
                 @unless ($filtersOpen) style="display: none" @endunless
                 class="mt-5 space-y-6 border-t border-gray-200 pt-5">

                {{-- Diets. Every diet ticked must be on the listing. --}}
                <fieldset>
                    <legend class="text-base font-bold text-gray-900">{{ __('Diet') }}</legend>
                    <p class="mt-1 text-sm text-gray-700">{{ __('Only show food with every diet you tick.') }}</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($dietaryTags as $tag)
                            <x-label inline chip>
                                <x-checkbox name="diets[]" value="{{ $tag->value }}"
                                            :checked="in_array($tag->value, $tickedDiets)" />
                                <span>{{ $tag->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('diets.*')" />
                </fieldset>

                {{-- Allergens to avoid --}}
                <fieldset>
                    <legend class="text-base font-bold text-gray-900">{{ __('Hide food that contains') }}</legend>
                    <p class="mt-1 text-sm text-gray-700">{{ __('Food with unknown allergens is also hidden when you tick any of these.') }}</p>

                    {{-- If they agreed to use their allergy profile, say it's being used too --}}
                    @if ($profileAllergens !== [])
                        <p class="mt-3 rounded-xl bg-brand-50 p-3 text-base text-brand-900">
                            {{ __('Your allergy profile is also used:') }}
                            {{ collect($profileAllergens)->map(fn ($value) => App\Support\Allergen::from($value)->label())->join(', ') }}.
                        </p>
                    @endif

                    <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($allergens as $allergen)
                            <x-label inline chip>
                                <x-checkbox name="allergens[]" value="{{ $allergen->value }}"
                                            :checked="in_array($allergen->value, $tickedAllergens)" />
                                <span>{{ $allergen->label() }}</span>
                            </x-label>
                        @endforeach
                    </div>
                    <x-input-error class="mt-2" :messages="$errors->get('allergens.*')" />
                </fieldset>

                {{-- Untick everything, or use the filters. "Apply filters" searches if there's a postcode
                     or location, otherwise it browses every listing (see filtersAction). Without
                     JavaScript it goes back to the page they're on. --}}
                <div class="flex flex-wrap gap-3">
                    <x-button variant="primary"
                              formaction="{{ $searched ? route('search.results') : route('search.index') }}"
                              x-on:click="$el.formAction = filtersAction()">
                        {{ __('Apply filters') }}
                    </x-button>
                    <x-button variant="ghost" type="button" x-on:click="clearFilters()">{{ __('Clear filters') }}</x-button>
                </div>
            </div>
        </form>

        {{-- The listings. Alpine remembers if the grid or the map is showing. --}}
        <section aria-labelledby="results-heading" class="space-y-5" x-data="{ view: 'grid' }">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                {{-- What's showing, and how many --}}
                <div>
                    <h2 id="results-heading" class="text-2xl font-extrabold text-gray-900">
                        {{ $searched ? __('Food near you') : __('All available food') }}
                    </h2>
                    <p class="mt-1 text-base text-gray-800">
                        @if ($searched)
                            {{ trans_choice(':count result within :km km|:count results within :km km', $listings->count(), ['km' => $radius]) }}
                        @else
                            {{ trans_choice(':count listing|:count listings', $listings->total()) }}.
                            {{ __('Search with a postcode to see how far away each one is.') }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    {{-- The sort order, as links, so changing it works with a keyboard and without
                         JavaScript. The one in use is marked with aria-current. --}}
                    <nav aria-label="{{ __('Sort listings') }}" class="flex flex-wrap items-center gap-2">
                        <span class="text-base font-bold text-gray-800" aria-hidden="true">{{ __('Sort') }}:</span>
                        <ul class="flex flex-wrap gap-1 rounded-xl bg-gray-100 p-1">
                            @foreach ($sortOptions as $option)
                                <li>
                                    <a href="{{ request()->fullUrlWithQuery(['sort' => $option->value, 'page' => null]) }}"
                                       @if ($option === $sort) aria-current="true" @endif
                                       @class([
                                           'inline-flex min-h-11 items-center rounded-lg px-3 text-base font-bold',
                                           'bg-white text-brand-900 shadow-sm ring-1 ring-brand-800' => $option === $sort,
                                           'text-gray-800 hover:bg-white/70' => $option !== $sort,
                                       ])>{{ __($option->label()) }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>

                    {{-- Grid or map. Only after a search with results, because the map needs a place
                         to centre on. aria-pressed tells screen readers which one is showing. --}}
                    @if ($searched && $listings->isNotEmpty())
                        <div role="group" aria-label="{{ __('Show results as') }}" class="flex gap-1 rounded-xl bg-gray-100 p-1">
                            <button type="button" x-on:click="view = 'grid'" x-bind:aria-pressed="(view === 'grid').toString()" aria-pressed="true"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-base font-bold text-gray-800"
                                    x-bind:class="view === 'grid' ? 'bg-white text-brand-900 shadow-sm ring-1 ring-brand-800' : 'hover:bg-white/70'">
                                <x-icon name="grid" class="h-5 w-5" />
                                {{ __('Grid') }}
                            </button>
                            {{-- The map is only drawn the first time it's opened (see search-map.js) --}}
                            <button type="button" x-on:click="view = 'map'; $nextTick(() => window.dispatchEvent(new Event('show-search-map')))"
                                    x-bind:aria-pressed="(view === 'map').toString()" aria-pressed="false"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-lg px-3 text-base font-bold text-gray-800"
                                    x-bind:class="view === 'map' ? 'bg-white text-brand-900 shadow-sm ring-1 ring-brand-800' : 'hover:bg-white/70'">
                                <x-icon name="map" class="h-5 w-5" />
                                {{ __('Map') }}
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @if ($listings->isEmpty())
                {{-- Nothing to show: say what to try next --}}
                <x-empty-state>
                    @if ($searched)
                        {{ __('No food found. Try a bigger distance or fewer filters.') }}
                    @elseif ($filterCount > 0)
                        {{ __('No food matches your filters. Try fewer filters.') }}
                    @else
                        {{ __('No food is listed right now. Check back later.') }}
                    @endif
                </x-empty-state>
            @else
                {{-- The map. Leaflet (resources/js/search-map.js) draws it from the data below.
                     The data only has rounded positions, never the exact pickup points. --}}
                @if ($searched)
                    <div x-show="view === 'map'" style="display: none">
                        {{-- p-0 and overflow-hidden let the map fill the card from edge to edge --}}
                        <x-card class="overflow-hidden !p-0">
                            <div id="search-map" class="h-96 w-full sm:h-[32rem]"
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
                    </div>
                    @vite('resources/js/search-map.js')
                @endif

                {{-- The grid of cards, in the chosen order: 1 column on phones, 2 on tablets, 3 on laptops --}}
                <ol x-show="view === 'grid'" class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($listings as $listing)
                        <li>
                            <x-food-card :listing="$listing" :show-distance="$searched" />
                        </li>
                    @endforeach
                </ol>

                {{-- When browsing, the listings come a page at a time --}}
                @unless ($searched)
                    {{ $listings->links() }}
                @endunless
            @endif
        </section>
    </div>
</x-app-layout>
