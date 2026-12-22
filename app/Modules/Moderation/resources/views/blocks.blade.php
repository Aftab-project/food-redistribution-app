{{-- Issue #12: the "Blocked people" page. It lists the people this person has blocked,
     by where they blocked them from (never by name), with a button to unblock each one. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="user">{{ __('Blocked people') }}</x-slot>

    <div class="max-w-2xl space-y-6">
        {{-- Messages after blocking or unblocking --}}
        @if (session('status') === 'blocked')
            <x-alert type="success">{{ __('Blocked. You won\'t see each other\'s listings or requests, and you can\'t reserve each other\'s food.') }}</x-alert>
        @elseif (session('status') === 'unblocked')
            <x-alert type="success">{{ __('Unblocked.') }}</x-alert>
        @endif

        <p class="text-base text-gray-800">
            {{ __('When you block someone, neither of you sees the other\'s listings or requests, neither of you can reserve the other\'s food, and you won\'t be told about each other\'s food or requests.') }}
        </p>

        @forelse ($blocks as $block)
            <x-card class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-base font-bold text-gray-900">{{ __('Blocked from') }} {{ $block->blocked_from }}</p>
                    <p class="text-sm text-gray-700">{{ __('On :date', ['date' => $block->created_at->format('j F Y')]) }}</p>
                </div>

                <form method="post" action="{{ route('blocks.destroy', $block) }}">
                    @csrf
                    @method('delete')
                    {{-- The hidden words tell screen reader users which block this button undoes --}}
                    <x-button variant="secondary">{{ __('Unblock') }}<span class="sr-only"> {{ $block->blocked_from }}</span></x-button>
                </form>
            </x-card>
        @empty
            <x-empty-state>{{ __('You haven\'t blocked anyone.') }}</x-empty-state>
        @endforelse
    </div>
</x-app-layout>
