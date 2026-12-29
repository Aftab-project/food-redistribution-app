{{-- The menu at the top of every logged-in page. It came with Laravel Breeze, and I added links
     for issue #4. Alpine keeps track of whether the phone menu is open.
     The full row of links only shows on wide screens (xl, 1280px and up), because five links,
     the bell and the name don't fit on one line on a smaller laptop. Smaller screens use the
     menu button instead. Nothing in the row wraps onto a second line (whitespace-nowrap). --}}
{{-- Issue #10: how many unread notifications this person has, for the bell. --}}
@php($unreadCount = Auth::user()->unreadNotifications()->count())
<nav x-data="{ open: false }" aria-label="{{ __('Main menu') }}" class="border-b border-brand-100 bg-white shadow-sm">
    <!-- Primary Navigation Menu -->
    <div class="mx-auto max-w-6xl px-4 sm:px-6">
        <div class="flex h-16 justify-between">
            <div class="flex">
                <!-- Logo -->
                {{-- The logo and app name (from APP_NAME), linking to the home page --}}
                <div class="flex shrink-0 items-center">
                    <a href="{{ url('/') }}" class="flex items-center gap-2 rounded-xl text-lg font-extrabold text-brand-900">
                        <x-application-logo class="h-9 w-9" />
                        <span class="whitespace-nowrap">{{ config('app.name') }}</span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-5 xl:ms-8 xl:flex xl:items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>

                    {{-- Issue #7: the "Find food" search page. --}}
                    <x-nav-link :href="route('search.index')" :active="request()->routeIs('search.*')">
                        {{ __('Find food') }}
                    </x-nav-link>

                    {{-- Issue #6: the "My listings" page. --}}
                    <x-nav-link :href="route('listings.mine')" :active="request()->routeIs('listings.*')">
                        {{ __('My listings') }}
                    </x-nav-link>

                    {{-- Issue #8: the "My reservations" page. --}}
                    <x-nav-link :href="route('reservations.index')" :active="request()->routeIs('reservations.*')">
                        {{ __('My reservations') }}
                    </x-nav-link>

                    {{-- Issue #11: the Requests board. --}}
                    <x-nav-link :href="route('requests.index')" :active="request()->routeIs('requests.*')">
                        {{ __('Requests') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden xl:ms-6 xl:flex xl:items-center">
                {{-- Issue #10: the notifications bell with the unread count. It's a normal link, so it
                     works with the keyboard. The screen-reader text says the count in words. --}}
                <a href="{{ route('notifications.index') }}"
                   class="relative me-3 inline-flex h-11 w-11 items-center justify-center rounded-full text-brand-900 hover:bg-brand-50">
                    <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="sr-only">{{ __('Notifications, :count unread', ['count' => $unreadCount]) }}</span>
                    @if ($unreadCount > 0)
                        <span aria-hidden="true" class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-400 px-1 text-xs font-extrabold text-gray-900 ring-2 ring-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    {{-- The button with their name that opens the menu --}}
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex min-h-11 items-center whitespace-nowrap rounded-xl px-3 text-base font-semibold text-gray-800 hover:bg-brand-50 hover:text-brand-900">
                            {{-- A very long name is cut short with "…" so it stays on one line --}}
                            <div class="max-w-40 truncate">{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg aria-hidden="true" class="h-4 w-4 fill-current" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    {{-- What's inside the menu --}}
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        {{-- Issue #5: link to the allergy profile page. --}}
                        <x-dropdown-link :href="route('allergy-profile.show')">
                            {{ __('Allergy profile') }}
                        </x-dropdown-link>

                        {{-- Issue #4: link to the "Download my data" page. --}}
                        <x-dropdown-link :href="route('account.export')">
                            {{ __('Download my data') }}
                        </x-dropdown-link>

                        {{-- Issue #12: the "Blocked people" page. --}}
                        <x-dropdown-link :href="route('blocks.index')">
                            {{ __('Blocked people') }}
                        </x-dropdown-link>

                        {{-- Issue #4: only admins see the "Manage users" link. --}}
                        @can('viewAny', App\Models\User::class)
                            <x-dropdown-link :href="route('admin.users.index')">
                                {{ __('Manage users') }}
                            </x-dropdown-link>
                        @endcan

                        {{-- Issue #12: only moderators and admins see the moderation queue link. --}}
                        @can('viewAny', App\Modules\Moderation\Models\Report::class)
                            <x-dropdown-link :href="route('moderation.queue')">
                                {{ __('Moderation queue') }}
                            </x-dropdown-link>
                        @endcan

                        {{-- Issue #12: only admins see the audit log link. --}}
                        @can('viewAny', App\Modules\Moderation\Models\AuditLog::class)
                            <x-dropdown-link :href="route('admin.audit-log')">
                                {{ __('Audit log') }}
                            </x-dropdown-link>
                        @endcan

                        <!-- Authentication -->
                        {{-- Logging out sends a form (not a plain link), so other websites can't log people out.
                             A thin line above it keeps it apart from the other links. --}}
                        <form method="POST" action="{{ route('logout') }}" class="border-t border-gray-100">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center xl:hidden">
                {{-- Issue #10: the same bell for phones, next to the menu button. --}}
                <a href="{{ route('notifications.index') }}"
                   class="relative me-1 inline-flex h-11 w-11 items-center justify-center rounded-full text-brand-900 hover:bg-brand-50">
                    <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="sr-only">{{ __('Notifications, :count unread', ['count' => $unreadCount]) }}</span>
                    @if ($unreadCount > 0)
                        <span aria-hidden="true" class="absolute -right-0.5 -top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent-400 px-1 text-xs font-extrabold text-gray-900 ring-2 ring-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                {{-- The menu button. aria-expanded tells screen readers if the menu is open. --}}
                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="phone-menu"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-brand-900 hover:bg-brand-50">
                    <span class="sr-only">{{ __('Menu') }}</span>
                    <svg aria-hidden="true" class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="phone-menu" :class="{'block': open, 'hidden': ! open}" class="hidden xl:hidden">
        <div class="space-y-1 pb-3 pt-2">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>

            {{-- Issue #7: the same "Find food" link for the phone menu. --}}
            <x-responsive-nav-link :href="route('search.index')" :active="request()->routeIs('search.*')">
                {{ __('Find food') }}
            </x-responsive-nav-link>

            {{-- Issue #6: the same "My listings" link for the phone menu. --}}
            <x-responsive-nav-link :href="route('listings.mine')" :active="request()->routeIs('listings.*')">
                {{ __('My listings') }}
            </x-responsive-nav-link>

            {{-- Issue #8: the same "My reservations" link for the phone menu. --}}
            <x-responsive-nav-link :href="route('reservations.index')" :active="request()->routeIs('reservations.*')">
                {{ __('My reservations') }}
            </x-responsive-nav-link>

            {{-- Issue #11: the same Requests board link for the phone menu. --}}
            <x-responsive-nav-link :href="route('requests.index')" :active="request()->routeIs('requests.*')">
                {{ __('Requests') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        {{-- Their name and email at the top of the phone menu --}}
        <div class="border-t border-brand-100 pb-1 pt-4">
            <div class="px-4">
                <div class="text-base font-bold text-gray-900">{{ Auth::user()->name }}</div>
                <div class="text-sm text-gray-700">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                {{-- Issue #5: the same link for the mobile menu. --}}
                <x-responsive-nav-link :href="route('allergy-profile.show')">
                    {{ __('Allergy profile') }}
                </x-responsive-nav-link>

                {{-- Issue #4: the same "Download my data" link for the phone menu. --}}
                <x-responsive-nav-link :href="route('account.export')">
                    {{ __('Download my data') }}
                </x-responsive-nav-link>

                {{-- Issue #12: the same "Blocked people" link for the phone menu. --}}
                <x-responsive-nav-link :href="route('blocks.index')">
                    {{ __('Blocked people') }}
                </x-responsive-nav-link>

                {{-- Issue #4: only admins see the "Manage users" link. --}}
                @can('viewAny', App\Models\User::class)
                    <x-responsive-nav-link :href="route('admin.users.index')">
                        {{ __('Manage users') }}
                    </x-responsive-nav-link>
                @endcan

                {{-- Issue #12: the same moderation queue and audit log links for the phone menu. --}}
                @can('viewAny', App\Modules\Moderation\Models\Report::class)
                    <x-responsive-nav-link :href="route('moderation.queue')">
                        {{ __('Moderation queue') }}
                    </x-responsive-nav-link>
                @endcan
                @can('viewAny', App\Modules\Moderation\Models\AuditLog::class)
                    <x-responsive-nav-link :href="route('admin.audit-log')">
                        {{ __('Audit log') }}
                    </x-responsive-nav-link>
                @endcan

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
