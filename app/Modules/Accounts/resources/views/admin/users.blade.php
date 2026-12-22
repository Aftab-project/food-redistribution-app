{{-- Issue #4: the admin's "Manage users" page. It lists every user and lets an admin change their role. --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="users">{{ __('Manage users') }}</x-slot>

    <div class="space-y-4">
        {{-- A message after a role is changed.
             role="status" makes screen readers read it out. --}}
        @if (session('status'))
            <x-alert type="success">{{ session('status') }}</x-alert>
        @endif

        <x-card class="overflow-x-auto">
            {{-- The table of users --}}
            <table class="w-full text-left text-base">
                {{-- A hidden title for the table, so screen readers know what it's for --}}
                <caption class="sr-only">{{ __('Users and their roles') }}</caption>
                {{-- The column headings --}}
                <thead>
                    <tr class="border-b-2 border-brand-200">
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('Name') }}</th>
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('Email') }}</th>
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('Role') }}</th>
                        {{-- Issue #12: whether they're suspended --}}
                        <th scope="col" class="py-3 font-extrabold text-gray-900">{{ __('Account') }}</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- One row for each user --}}
                    @foreach ($users as $account)
                        <tr class="border-b border-gray-200 align-top transition-colors hover:bg-brand-50/60 motion-reduce:transition-none">
                            <td class="py-3 pe-4">{{ $account->name }}</td>
                            <td class="py-3 pe-4 break-all">{{ $account->email }}</td>
                            <td class="py-3">
                                {{-- If the admin is allowed to change this person's role (not their own),
                                     show a drop-down list and a Save button --}}
                                @can('changeRole', $account)
                                    <form method="post" action="{{ route('admin.users.role', $account) }}" class="flex flex-wrap items-center gap-2">
                                        {{-- A hidden security token that stops other websites sending this form --}}
                                        @csrf
                                        {{-- Tells Laravel this form is changing something that already exists --}}
                                        @method('patch')
                                        {{-- A label only screen readers can see, so they know whose role this is --}}
                                        <label for="role_{{ $account->id }}" class="sr-only">{{ __('Role for :name', ['name' => $account->name]) }}</label>
                                        <x-select id="role_{{ $account->id }}" name="role">
                                            {{-- One option for each role, with their current role already picked --}}
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->value }}" @selected($account->role === $role)>{{ $role->label() }}</option>
                                            @endforeach
                                        </x-select>
                                        <x-button>{{ __('Save') }}</x-button>
                                    </form>
                                {{-- Otherwise (their own row), just show the role as text --}}
                                @else
                                    {{ $account->role->label() }}
                                @endcan
                            </td>
                            {{-- Issue #12: "Suspended" with a button to lift it, or "Active" --}}
                            <td class="py-3">
                                @if ($account->isSuspended())
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge type="status" value="suspended">{{ __('Suspended') }}</x-badge>
                                        @can('liftSuspension', $account)
                                            <form method="post" action="{{ route('admin.users.lift-suspension', $account) }}">
                                                @csrf
                                                @method('delete')
                                                {{-- The hidden words tell screen reader users whose suspension this lifts --}}
                                                <x-button variant="secondary">{{ __('Lift suspension') }}<span class="sr-only"> {{ __('for :name', ['name' => $account->name]) }}</span></x-button>
                                            </form>
                                        @endcan
                                    </div>
                                @else
                                    <x-badge type="status" value="active">{{ __('Active') }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Links to the next and previous pages of users --}}
            <div class="mt-4">{{ $users->links() }}</div>
        </x-card>
    </div>
</x-app-layout>
