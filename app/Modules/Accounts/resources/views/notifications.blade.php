{{-- Issue #10: the Notifications page. People see only their own notifications,
     can open each one, and can mark one or all of them as read. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Notifications') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-4">
            {{-- A message after marking something as read. role="status" makes screen readers read it out. --}}
            @if (session('status') === 'notification-read')
                <p role="status" class="p-4 bg-green-50 text-green-800 rounded-md">{{ __('Notification marked as read.') }}</p>
            @elseif (session('status') === 'notifications-read')
                <p role="status" class="p-4 bg-green-50 text-green-800 rounded-md">{{ __('All notifications marked as read.') }}</p>
            @endif

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                @if ($notifications->isEmpty())
                    <p class="text-gray-700">{{ __('You have no notifications yet.') }}</p>
                @else
                    {{-- The "Mark all as read" button. Only shown if something is unread. --}}
                    @if (auth()->user()->unreadNotifications()->exists())
                        <form method="POST" action="{{ route('notifications.read-all') }}" class="mb-4">
                            @csrf
                            @method('PATCH')
                            <x-secondary-button type="submit">{{ __('Mark all as read') }}</x-secondary-button>
                        </form>
                    @endif

                    {{-- One list item per notification, newest first. --}}
                    <ul class="divide-y divide-gray-200">
                        @foreach ($notifications as $notification)
                            <li class="py-4 {{ $notification->read_at ? '' : 'border-l-4 border-indigo-600 ps-3' }}">
                                {{-- "Unread" is written out, so it doesn't rely on colour alone. --}}
                                @unless ($notification->read_at)
                                    <p class="text-sm font-semibold text-indigo-800">{{ __('Unread') }}</p>
                                @endunless

                                {{-- The buttons below point to this with aria-describedby, so a screen reader says what "Open" is for. --}}
                                <p id="notification-{{ $notification->id }}" class="text-gray-900">{{ $notification->data['message'] ?? '' }}</p>

                                {{-- When it was sent, e.g. "5 minutes ago". The full date is in datetime for screen readers and browsers. --}}
                                <p class="text-sm text-gray-600">
                                    <time datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->diffForHumans() }}</time>
                                </p>

                                <div class="mt-2 flex flex-wrap gap-2">
                                    {{-- Opening marks it as read, so it's a form rather than a plain link. --}}
                                    <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-primary-button type="submit" aria-describedby="notification-{{ $notification->id }}">{{ __('Open') }}</x-primary-button>
                                    </form>

                                    @unless ($notification->read_at)
                                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-secondary-button type="submit" aria-describedby="notification-{{ $notification->id }}">{{ __('Mark as read') }}</x-secondary-button>
                                        </form>
                                    @endunless
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    {{-- Links to older pages, if there are more than 20. --}}
                    <div class="mt-4">{{ $notifications->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
