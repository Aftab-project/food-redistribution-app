{{-- Issue #12: the moderation queue. One card for each reported item, with how many open
     reports it has, each reason and note, and the three buttons. Moderators and admins only. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="shield-check" :description="__('Reported items, oldest first. Each one shows every open report about it.')">{{ __('Moderation queue') }}</x-slot>

    <div class="space-y-6">
        {{-- A message after pressing one of the buttons --}}
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        @forelse ($items as $reports)
            {{-- The oldest report about this item. The buttons use it. --}}
            @php($first = $reports->first())
            @php($item = $first->reportable)
            @php($type = App\Modules\Moderation\Models\Report::typeLabel($first->reportable_type))

            <x-card as="article" class="space-y-4" aria-labelledby="item-{{ $first->id }}">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 id="item-{{ $first->id }}" class="text-xl font-extrabold text-gray-900">
                        {{-- The kind of item and what it is, or a note that it's gone --}}
                        {{ ucfirst($type) }}:
                        @if ($item)
                            {{ App\Modules\Moderation\Models\Report::describe($item) }}
                        @else
                            {{ __('deleted by the person who posted it') }}
                        @endif
                    </h2>
                    <x-badge type="highlight">{{ trans_choice(':count report|:count reports', $reports->count()) }}</x-badge>
                </div>

                {{-- A link to see the listing (for a listing or photo) --}}
                @if ($item instanceof App\Modules\Listings\Models\Listing)
                    <a href="{{ route('listings.show', $item) }}" class="inline-flex min-h-11 items-center font-bold text-brand-900 underline decoration-2 underline-offset-4">{{ __('Open the listing') }}</a>
                @elseif ($item instanceof App\Modules\Listings\Models\ListingPhoto)
                    <a href="{{ route('listings.photos.show', [$item->listing, $item]) }}" class="inline-flex min-h-11 items-center font-bold text-brand-900 underline decoration-2 underline-offset-4">{{ __('Open the photo') }}</a>
                @endif

                {{-- Each report: the reason, the note (if any) and when --}}
                <ul class="space-y-2">
                    @foreach ($reports as $report)
                        <li class="rounded-xl border-s-4 border-accent-400 bg-gray-50 p-3 text-base text-gray-900">
                            <p><span class="font-bold">{{ $report->reason->label() }}</span> · {{ $report->created_at->format('j M Y, H:i') }}</p>
                            @if ($report->note)
                                <p class="mt-1 whitespace-pre-line text-gray-800">{{ $report->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>

                {{-- The buttons. Each one only shows if ReportPolicy allows it. --}}
                <div class="flex flex-wrap items-center gap-3 border-t border-gray-200 pt-4">
                    @can('dismiss', $first)
                        <form method="post" action="{{ route('moderation.dismiss', $first) }}">
                            @csrf
                            @method('patch')
                            <x-button variant="secondary">{{ __('Dismiss') }}</x-button>
                        </form>
                    @endcan

                    @can('remove', $first)
                        <form method="post" action="{{ route('moderation.remove', $first) }}">
                            @csrf
                            @method('patch')
                            <x-button variant="danger">
                                @if ($item instanceof App\Modules\Listings\Models\Listing)
                                    {{ __('Withdraw listing') }}
                                @elseif ($item instanceof App\Modules\Requests\Models\FoodRequest)
                                    {{ __('Close request') }}
                                @else
                                    {{ __('Delete photo') }}
                                @endif
                            </x-button>
                        </form>
                    @endcan

                    @can('suspend', $first)
                        <form method="post" action="{{ route('moderation.suspend', $first) }}">
                            @csrf
                            @method('patch')
                            <x-button variant="danger">{{ __('Suspend the person who posted it') }}</x-button>
                        </form>
                    @endcan
                </div>
            </x-card>
        @empty
            <x-empty-state :hint="__('New reports show here as soon as someone sends one.')">{{ __('There are no open reports.') }}</x-empty-state>
        @endforelse
    </div>
</x-app-layout>
