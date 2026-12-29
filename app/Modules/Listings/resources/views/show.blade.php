{{-- Issue #6: a listing's own page. Anyone logged in can see it (if ListingPolicy::view allows).
     The exact address only shows to the donor, and to a recipient once their reservation is confirmed.
     On big screens the photos and details are on the left, and a panel with the portions,
     the Reserve form and the buttons is on the right. On phones the panel comes after the details. --}}
<x-app-layout>
    {{-- The page heading is the listing's title --}}
    <x-slot name="header" icon="basket">{{ $listing->title }}</x-slot>

    <div class="space-y-6">
        {{-- Message after saving --}}
        @if (session('status') === 'listing-saved')
            <x-alert type="success">{{ __('Listing saved.') }}</x-alert>
        {{-- Issue #12: message after reporting the listing or one of its photos --}}
        @elseif (session('status') === 'report-sent')
            <x-alert type="success">{{ __('Thanks. Your report has been sent to a moderator.') }}</x-alert>
        @endif

        {{-- If it's been withdrawn (only the donor can still see it) --}}
        {{-- Issue #12: if a moderator removed it, say that instead --}}
        @if ($listing->status === App\Modules\Listings\Enums\ListingStatus::Removed)
            <x-alert type="warning">
                <p class="font-bold">{{ __('A moderator removed this listing after it was reported. Other people can\'t see it.') }}</p>
            </x-alert>
        {{-- If the pickup window has ended, say that --}}
        @elseif ($listing->status === App\Modules\Listings\Enums\ListingStatus::Ended)
            <x-alert type="warning">
                <p class="font-bold">{{ __('The pickup time for this listing has ended. Other people can\'t see it.') }}</p>
            </x-alert>
        @elseif (! $listing->isActive())
            <x-alert type="warning">
                <p class="font-bold">{{ __('You withdrew this listing. Other people can\'t see it.') }}</p>
            </x-alert>
        @endif

        {{-- The warnings go first so nobody misses them --}}
        @if ($listing->hasUnknownAllergens())
            @include('listings::partials.unknown-allergens-warning')
        @endif
        @if ($listing->isPastBestBefore())
            @include('listings::partials.best-before-notice')
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-card class="space-y-6 lg:col-span-2">
            {{-- Issue #21: the listing's photos, if it has any. The first one is big, and any
                 others sit side by side underneath it. --}}
            @if ($listing->photos->isNotEmpty())
                <ul class="grid grid-cols-2 gap-3">
                    @foreach ($listing->photos as $photo)
                        <li @class(['col-span-2' => $loop->first])>
                            <img src="{{ route('listings.photos.show', [$listing, $photo]) }}"
                                 alt="{{ $photo->altText() }}"
                                 @class([
                                     'w-full rounded-xl bg-brand-50 object-cover ring-1 ring-black/5',
                                     'aspect-[16/10]' => $loop->first,
                                     'aspect-[4/3]' => ! $loop->first,
                                 ])>
                            {{-- Issue #12: a link to report this photo, for people who can (not the donor) --}}
                            @can('create', [App\Modules\Moderation\Models\Report::class, $photo])
                                <a href="{{ route('reports.photo', [$listing, $photo]) }}" class="mt-1 inline-flex min-h-11 items-center rounded-md text-sm font-semibold text-gray-700 underline underline-offset-4 hover:text-brand-900">
                                    {{ __('Report photo') }}<span class="sr-only"> {{ $loop->iteration }}</span>
                                </a>
                            @endcan
                        </li>
                    @endforeach
                </ul>
            @endif

            {{-- The description --}}
            <p class="max-w-prose whitespace-pre-line text-lg leading-relaxed text-gray-900">{{ $listing->description }}</p>

            {{-- The details, as a list of labels and values --}}
            <dl class="grid grid-cols-1 gap-x-4 gap-y-3 border-t border-gray-200 pt-5 text-base sm:grid-cols-3">
                <dt class="font-bold text-gray-800">{{ __('Portions left') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->portions }}</dd>

                <dt class="font-bold text-gray-800">{{ $listing->date_type->label() }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->food_date->format('j F Y') }}</dd>

                <dt class="font-bold text-gray-800">{{ __('Allergens') }}</dt>
                <dd class="flex flex-wrap gap-2 text-gray-900 sm:col-span-2">
                    {{-- Show the allergen names, or "None of the 14", or "Unknown" --}}
                    @if ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::Contains)
                        @foreach ($listing->allergens as $value)
                            <x-badge type="allergen">{{ App\Support\Allergen::from($value)->label() }}</x-badge>
                        @endforeach
                    @elseif ($listing->allergen_status === App\Modules\Listings\Enums\AllergenStatus::None)
                        {{ __('None of the 14 allergens') }}
                    @else
                        <span class="font-bold text-red-800">{{ __('Unknown') }}</span>
                    @endif
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Dietary tags') }}</dt>
                <dd class="flex flex-wrap gap-2 text-gray-900 sm:col-span-2">
                    @forelse ($listing->dietary_tags ?? [] as $value)
                        <x-badge type="dietary">{{ App\Support\DietaryTag::from($value)->label() }}</x-badge>
                    @empty
                        {{ __('None') }}
                    @endforelse
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Pickup') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">
                    {{ $listing->pickupWindowLabel() }}
                </dd>

                <dt class="font-bold text-gray-800">{{ __('Postcode') }}</dt>
                <dd class="text-gray-900 sm:col-span-2">{{ $listing->postcode }}</dd>

                {{-- The exact address. Only people ListingPolicy::viewAddress allows can see it. --}}
                @can('viewAddress', $listing)
                    <dt class="font-bold text-gray-800">{{ __('Pickup address') }}</dt>
                    <dd class="font-bold text-gray-900 sm:col-span-2">
                        <span class="inline-flex items-start gap-1">
                            <x-icon name="map-pin" class="mt-0.5 h-5 w-5 shrink-0 text-brand-800" />
                            {{ $listing->pickup_address }}
                        </span>
                    </dd>
                @else
                    <dt class="font-bold text-gray-800">{{ __('Pickup address') }}</dt>
                    <dd class="text-gray-900 sm:col-span-2">{{ __('Shown once your reservation is confirmed.') }}</dd>
                @endcan
            </dl>
        </x-card>

        {{-- The side panel: the "food label" with the portions and date, then the buttons --}}
        {{-- id="reserve" lets the "Reserve" button on the Find food cards jump straight here --}}
        <aside id="reserve" aria-label="{{ __('Reserve or manage this listing') }}" class="scroll-mt-6 space-y-4 lg:sticky lg:top-6">
        <x-card class="space-y-5">
            <div class="space-y-2 rounded-xl border-2 border-dashed border-accent-300 bg-accent-50/60 p-4">
                <p class="text-2xl font-extrabold text-accent-900">{{ trans_choice(':count portion left|:count portions left', $listing->portions) }}</p>
                <x-badge type="date" :value="$listing->date_type->value">{{ $listing->date_type->label() }} {{ $listing->food_date->format('j F Y') }}</x-badge>
            </div>

            {{-- Issue #8: the Reserve form, if this person can reserve it (ReservationPolicy::create) --}}
            @can('create', [App\Modules\Reservations\Models\Reservation::class, $listing])
                @include('reservations::partials.reserve-form')
            @endcan

            {{-- Edit and withdraw buttons. Only the donor sees them, while it's still up. --}}
            @can('update', $listing)
                <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-5">
                    <x-button variant="secondary" :href="route('listings.edit', $listing)">
                        <x-icon name="pencil" class="h-4 w-4" />
                        {{ __('Edit') }}
                    </x-button>

                    <form method="post" action="{{ route('listings.withdraw', $listing) }}">
                        @csrf
                        @method('patch')
                        <x-button variant="danger">{{ __('Withdraw') }}</x-button>
                    </form>
                </div>
            @endcan

            {{-- Issue #12: report the listing, or block the person who posted it.
                 Only people who aren't the donor see these. --}}
            @if (auth()->user()->can('create', [App\Modules\Moderation\Models\Report::class, $listing]) || auth()->user()->can('create', [App\Modules\Moderation\Models\Block::class, $listing]))
                <div class="flex flex-col items-start gap-1 border-t border-gray-200 pt-4">
                    @can('create', [App\Modules\Moderation\Models\Report::class, $listing])
                        <x-button variant="ghost" :href="route('reports.listing', $listing)">{{ __('Report this listing') }}</x-button>
                    @endcan

                    @can('create', [App\Modules\Moderation\Models\Block::class, $listing])
                        <form method="post" action="{{ route('blocks.listing', $listing) }}">
                            @csrf
                            <x-button variant="ghost">{{ __('Block the person who posted this') }}</x-button>
                        </form>
                    @endcan
                </div>
            @endif
        </x-card>
        </aside>
        </div>
    </div>
</x-app-layout>
