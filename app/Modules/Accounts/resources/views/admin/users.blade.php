<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Manage users') }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                @if (session('status'))
                    <p class="mb-4 text-sm text-green-700" role="status">{{ session('status') }}</p>
                @endif

                <table class="w-full text-sm text-left">
                    <caption class="sr-only">{{ __('Users and their roles') }}</caption>
                    <thead>
                        <tr class="border-b">
                            <th scope="col" class="py-2">{{ __('Name') }}</th>
                            <th scope="col" class="py-2">{{ __('Email') }}</th>
                            <th scope="col" class="py-2">{{ __('Role') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $account)
                            <tr class="border-b">
                                <td class="py-2">{{ $account->name }}</td>
                                <td class="py-2">{{ $account->email }}</td>
                                <td class="py-2">
                                    @can('changeRole', $account)
                                        <form method="post" action="{{ route('admin.users.role', $account) }}" class="flex items-center gap-2">
                                            @csrf
                                            @method('patch')
                                            <label for="role_{{ $account->id }}" class="sr-only">{{ __('Role for :name', ['name' => $account->name]) }}</label>
                                            <select id="role_{{ $account->id }}" name="role" class="border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                                                @foreach ($roles as $role)
                                                    <option value="{{ $role->value }}" @selected($account->role === $role)>{{ $role->label() }}</option>
                                                @endforeach
                                            </select>
                                            <x-primary-button>{{ __('Save') }}</x-primary-button>
                                        </form>
                                    @else
                                        {{ $account->role->label() }}
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="mt-4">{{ $users->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
