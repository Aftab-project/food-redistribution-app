{{-- Issue #11: the Requests board. Their own requests at the top (to close or delete),
     then open requests near a postcode, newest first. Only the area (e.g. "SW1A") is shown,
     never the full postcode or who asked. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="clipboard-list">{{ __('Requests board') }}</x-slot>

    <div class="space-y-8">
        {{-- Messages after posting, closing or deleting a request --}}
        @if (session('status') === 'request-posted')
            <x-alert type="success">{{ __('Request posted. We\'ll let you know if matching food is listed near you.') }}</x-alert>
        @elseif (session('status') === 'request-closed')
            <x-alert type="success">{{ __('Request closed.') }}</x-alert>
        @elseif (session('status') === 'request-deleted')
            <x-alert type="success">{{ __('Request deleted.') }}</x-alert>
        {{-- Issue #12: message after reporting a request --}}
        @elseif (session('status') === 'report-sent')
            <x-alert type="success">{{ __('Thanks. Your report has been sent to a moderator.') }}</x-alert>
        @endif

        <p class="text-base text-gray-800">
            {{ __('Ask for the food you need. When someone nearby lists food that matches, you\'ll get a notification.') }}
        </p>

        <x-button :href="route('requests.create')">{{ __('Ask for food') }}</x-button>

        {{-- Their own requests --}}
        <section aria-labelledby="my-requests-heading" class="space-y-4">
            <h2 id="my-requests-heading" class="text-2xl font-extrabold text-gray-900">{{ __('My requests') }}</h2>

            @forelse ($mine as $foodRequest)
                <x-card as="article" class="space-y-3">
                    @include('requests::partials.details', ['foodRequest' => $foodRequest])

                    <div class="flex flex-wrap items-center gap-3">
                        {{-- Open or closed, in words as well as colour --}}
                        {{-- Issue #12: or "Removed by a moderator" if a moderator took it down --}}
                        <x-badge type="status" :value="$foodRequest->isOpen() ? 'active' : 'closed'">
                            @if ($foodRequest->isOpen())
                                {{ __('Open') }}
                            @elseif ($foodRequest->status === App\Modules\Requests\Enums\FoodRequestStatus::Removed)
                                {{ __('Removed by a moderator') }}
                            @else
                                {{ __('Closed') }}
                            @endif
                        </x-badge>

                        @can('close', $foodRequest)
                            <form method="post" action="{{ route('requests.close', $foodRequest) }}">
                                @csrf
                                @method('patch')
                                <x-button variant="secondary">{{ __('Close') }}<span class="sr-only"> "{{ $foodRequest->title }}"</span></x-button>
                            </form>
                        @endcan

                        @can('delete', $foodRequest)
                            <form method="post" action="{{ route('requests.destroy', $foodRequest) }}">
                                @csrf
                                @method('delete')
                                <x-button variant="danger">{{ __('Delete') }}<span class="sr-only"> "{{ $foodRequest->title }}"</span></x-button>
                            </form>
                        @endcan
                    </div>
                </x-card>
            @empty
                <x-empty-state>{{ __('You haven\'t asked for any food yet.') }}</x-empty-state>
            @endforelse
        </section>

        {{-- Requests near a postcode --}}
        <section aria-labelledby="nearby-heading" class="space-y-4">
            <h2 id="nearby-heading" class="text-2xl font-extrabold text-gray-900">{{ __('Requests near you') }}</h2>

            {{-- The postcode form. It uses GET so the results have their own web address. --}}
            <x-card>
                <form method="get" action="{{ route('requests.index') }}" class="space-y-6">
                    <div>
                        <x-label for="postcode" :value="__('Your postcode')" />
                        <x-input id="postcode" name="postcode" type="text" class="mt-1 w-full sm:max-w-xs"
                                 autocomplete="postal-code" :value="request('postcode')" />
                        <x-input-error class="mt-2" :messages="$errors->get('postcode')" />
                    </div>

                    <fieldset>
                        <legend class="block text-base font-bold text-gray-900">{{ __('How far?') }}</legend>
                        <div class="mt-1 flex flex-wrap gap-x-6">
                            @foreach ($radiusOptions as $km)
                                <x-label inline>
                                    <x-checkbox type="radio" name="radius" value="{{ $km }}" :checked="$radius === $km" />
                                    <span>{{ $km }} km</span>
                                </x-label>
                            @endforeach
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('radius')" />
                    </fieldset>

                    <x-button class="w-full sm:w-auto">{{ __('Show requests') }}</x-button>
                </form>
            </x-card>

            {{-- The results, once they've typed a postcode --}}
            @if ($nearby !== null)
                @forelse ($nearby as $foodRequest)
                    <x-card as="article" class="space-y-3">
                        @include('requests::partials.details', ['foodRequest' => $foodRequest])

                        {{-- Issue #12: report the request, or block the person who asked.
                             The hidden words say which request each button is for. --}}
                        <div class="flex flex-wrap items-center gap-3">
                            @can('create', [App\Modules\Moderation\Models\Report::class, $foodRequest])
                                <x-button variant="secondary" :href="route('reports.request', $foodRequest)">{{ __('Report') }}<span class="sr-only"> "{{ $foodRequest->title }}"</span></x-button>
                            @endcan

                            @can('create', [App\Modules\Moderation\Models\Block::class, $foodRequest])
                                <form method="post" action="{{ route('blocks.request', $foodRequest) }}">
                                    @csrf
                                    <x-button variant="secondary">{{ __('Block the person who asked') }}<span class="sr-only"> "{{ $foodRequest->title }}"</span></x-button>
                                </form>
                            @endcan
                        </div>
                    </x-card>
                @empty
                    <x-empty-state>{{ __('There are no open requests near this postcode.') }}</x-empty-state>
                @endforelse

                {{ $nearby->links() }}
            @endif
        </section>
    </div>
</x-app-layout>
