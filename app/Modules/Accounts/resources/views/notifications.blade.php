{{-- Issue #10: the Notifications page. People see only their own notifications,
     can open each one, and can mark one or all of them as read. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="bell">{{ __('Notifications') }}</x-slot>

    <div class="max-w-3xl space-y-4">
        {{-- A message after marking something as read. role="status" makes screen readers read it out. --}}
        @if (session('status') === 'notification-read')
            <x-alert type="success">{{ __('Notification marked as read.') }}</x-alert>
        @elseif (session('status') === 'notifications-read')
            <x-alert type="success">{{ __('All notifications marked as read.') }}</x-alert>
        @endif

        @if ($notifications->isEmpty())
            <x-empty-state :hint="__('You\'ll get a notification here when someone reserves your food or a reservation changes.')">{{ __('You have no notifications yet.') }}</x-empty-state>
        @else
            {{-- The "Mark all as read" button. Only shown if something is unread. --}}
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    @method('PATCH')
                    <x-button variant="secondary" type="submit">{{ __('Mark all as read') }}</x-button>
                </form>
            @endif

            {{-- One card per notification, newest first. Unread ones have an amber bar on the left
                 and a bell in an amber circle; read ones have a grey bell. --}}
            <ul class="space-y-3">
                @foreach ($notifications as $notification)
                    <x-card as="li" class="flex gap-4 {{ $notification->read_at ? '' : 'border-s-[6px] border-accent-400' }}">
                        <span @class([
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-full',
                            'bg-accent-100 text-accent-900' => ! $notification->read_at,
                            'bg-gray-100 text-gray-700' => $notification->read_at,
                        ])>
                            <x-icon name="bell" class="h-5 w-5" />
                        </span>

                        <div class="min-w-0 flex-1 space-y-2">
                        {{-- "Unread" is written out, so it doesn't rely on colour alone. --}}
                        @unless ($notification->read_at)
                            <x-badge type="new">{{ __('Unread') }}</x-badge>
                        @endunless

                        {{-- The buttons below point to this with aria-describedby, so a screen reader says what "Open" is for. --}}
                        <p id="notification-{{ $notification->id }}" @class(['text-base text-gray-900', 'font-semibold' => ! $notification->read_at])>{{ $notification->data['message'] ?? '' }}</p>

                        {{-- When it was sent, e.g. "5 minutes ago". The full date is in datetime for screen readers and browsers. --}}
                        <p class="text-sm text-gray-700">
                            <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                        </p>

                        <div class="flex flex-wrap gap-3 pt-1">
                            {{-- Opening marks it as read, so it's a form rather than a plain link. --}}
                            <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                @csrf
                                @method('PATCH')
                                <x-button type="submit" aria-describedby="notification-{{ $notification->id }}">{{ __('Open') }}</x-button>
                            </form>

                            @unless ($notification->read_at)
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-button variant="secondary" type="submit" aria-describedby="notification-{{ $notification->id }}">{{ __('Mark as read') }}</x-button>
                                </form>
                            @endunless
                        </div>
                        </div>
                    </x-card>
                @endforeach
            </ul>

            {{-- Links to older pages, if there are more than 20. --}}
            <div class="mt-4">{{ $notifications->links() }}</div>
        @endif
    </div>
</x-app-layout>
