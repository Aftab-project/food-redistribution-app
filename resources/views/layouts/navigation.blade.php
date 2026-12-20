{{-- The menu at the top of every logged-in page. It came with Laravel Breeze, and I added links
     for issue #4. Alpine keeps track of whether the phone menu is open. --}}
{{-- Issue #10: how many unread notifications this person has, for the bell. --}}
@php($unreadCount = Auth::user()->unreadNotifications()->count())
<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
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
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                {{-- Issue #10: the notifications bell with the unread count. It's a normal link, so it
                     works with the keyboard. The screen-reader text says the count in words. --}}
                <a href="{{ route('notifications.index') }}"
                   class="relative me-3 p-2 rounded-full text-gray-600 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                    <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="sr-only">{{ __('Notifications, :count unread', ['count' => $unreadCount]) }}</span>
                    @if ($unreadCount > 0)
                        <span aria-hidden="true" class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-red-700 text-white text-xs font-semibold flex items-center justify-center">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    {{-- The button with their name that opens the menu --}}
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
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

                        {{-- Issue #4: only admins see the "Manage users" link. --}}
                        @can('viewAny', App\Models\User::class)
                            <x-dropdown-link :href="route('admin.users.index')">
                                {{ __('Manage users') }}
                            </x-dropdown-link>
                        @endcan

                        <!-- Authentication -->
                        {{-- Logging out sends a form (not a plain link), so other websites can't log people out --}}
                        <form method="POST" action="{{ route('logout') }}">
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
            <div class="-me-2 flex items-center sm:hidden">
                {{-- Issue #10: the same bell for phones, next to the menu button. --}}
                <a href="{{ route('notifications.index') }}"
                   class="relative me-2 p-2 rounded-full text-gray-600 hover:text-gray-800 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <svg aria-hidden="true" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span class="sr-only">{{ __('Notifications, :count unread', ['count' => $unreadCount]) }}</span>
                    @if ($unreadCount > 0)
                        <span aria-hidden="true" class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-red-700 text-white text-xs font-semibold flex items-center justify-center">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                    @endif
                </a>

                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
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
        </div>

        <!-- Responsive Settings Options -->
        {{-- Their name and email at the top of the phone menu --}}
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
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

                {{-- Issue #4: only admins see the "Manage users" link. --}}
                @can('viewAny', App\Models\User::class)
                    <x-responsive-nav-link :href="route('admin.users.index')">
                        {{ __('Manage users') }}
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
