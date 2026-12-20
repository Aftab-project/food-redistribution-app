{{-- Issue #4: the admin's "Manage users" page. It lists every user and lets an admin change their role. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manage users') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                {{-- A message after a role is changed.
                     role="status" makes screen readers read it out. --}}
                @if (session('status'))
                    <p class="mb-4 text-sm text-green-700" role="status">{{ session('status') }}</p>
                @endif

                {{-- The table of users --}}
                <table class="w-full text-sm text-left">
                    {{-- A hidden title for the table, so screen readers know what it's for --}}
                    <caption class="sr-only">{{ __('Users and their roles') }}</caption>
                    {{-- The column headings --}}
                    <thead>
                        <tr class="border-b">
                            <th scope="col" class="py-2">{{ __('Name') }}</th>
                            <th scope="col" class="py-2">{{ __('Email') }}</th>
                            <th scope="col" class="py-2">{{ __('Role') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- One row for each user --}}
                        @foreach ($users as $account)
                            <tr class="border-b">
                                <td class="py-2">{{ $account->name }}</td>
                                <td class="py-2">{{ $account->email }}</td>
                                <td class="py-2">
                                    {{-- If the admin is allowed to change this person's role (not their own),
                                         show a drop-down list and a Save button --}}
                                    @can('changeRole', $account)
                                        <form method="post" action="{{ route('admin.users.role', $account) }}" class="flex items-center gap-2">
                                            {{-- A hidden security token that stops other websites sending this form --}}
                                            @csrf
                                            {{-- Tells Laravel this form is changing something that already exists --}}
                                            @method('patch')
                                            {{-- A label only screen readers can see, so they know whose role this is --}}
                                            <label for="role_{{ $account->id }}" class="sr-only">{{ __('Role for :name', ['name' => $account->name]) }}</label>
                                            <select id="role_{{ $account->id }}" name="role" class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                                {{-- One option for each role, with their current role already picked --}}
                                                @foreach ($roles as $role)
                                                    <option value="{{ $role->value }}" @selected($account->role === $role)>{{ $role->label() }}</option>
                                                @endforeach
                                            </select>
                                            <x-primary-button>{{ __('Save') }}</x-primary-button>
                                        </form>
                                    {{-- Otherwise (their own row), just show the role as text --}}
                                    @else
                                        {{ $account->role->label() }}
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                {{-- Links to the next and previous pages of users --}}
                <div class="mt-4">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
