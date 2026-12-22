{{-- Issue #12: the audit log. Everything moderators and admins have done, newest first.
     Admins only. There are no buttons, because nobody can change or delete an entry.
     If someone's account has been deleted, they're shown as "deleted user". --}}
<x-app-layout>
    {{-- The page heading --}}
    <x-slot name="header" icon="clipboard-list">{{ __('Audit log') }}</x-slot>

    <x-card class="overflow-x-auto">
        @if ($entries->isEmpty())
            <x-empty-state compact>{{ __('Nothing has been recorded yet.') }}</x-empty-state>
        @else
            <table class="w-full text-left text-base">
                {{-- A hidden title for the table, so screen readers know what it's for --}}
                <caption class="sr-only">{{ __('Moderator and admin actions, newest first') }}</caption>
                <thead>
                    <tr class="border-b-2 border-brand-200">
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('When') }}</th>
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('Who') }}</th>
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('What') }}</th>
                        <th scope="col" class="py-3 pe-4 font-extrabold text-gray-900">{{ __('Item') }}</th>
                        <th scope="col" class="py-3 font-extrabold text-gray-900">{{ __('User affected') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($entries as $entry)
                        <tr class="border-b border-gray-200 align-top transition-colors hover:bg-brand-50/60 motion-reduce:transition-none">
                            <td class="py-3 pe-4 whitespace-nowrap">{{ $entry->created_at->format('j M Y, H:i') }}</td>
                            {{-- The moderator or admin, or "deleted user" --}}
                            <td class="py-3 pe-4">{{ $entry->actor?->name ?? __('deleted user') }}</td>
                            {{-- The action, with the old and new role for a role change,
                                 or how many reports it closed --}}
                            <td class="py-3 pe-4">
                                {{ $entry->action->label() }}
                                @if (isset($entry->details['from'], $entry->details['to']))
                                    <span class="text-gray-700">({{ $entry->details['from'] }} → {{ $entry->details['to'] }})</span>
                                @elseif (isset($entry->details['reports']))
                                    <span class="text-gray-700">({{ trans_choice(':count report|:count reports', $entry->details['reports']) }})</span>
                                @endif
                            </td>
                            {{-- The item: its kind, number and what it was --}}
                            <td class="py-3 pe-4">
                                @if (isset($entry->details['item_type']))
                                    {{ ucfirst(App\Modules\Moderation\Models\Report::typeLabel($entry->details['item_type'])) }} #{{ $entry->details['item_id'] }}
                                    @if ($entry->details['item'] ?? null)
                                        <span class="text-gray-700">· {{ $entry->details['item'] }}</span>
                                    @endif
                                @else
                                    <span class="text-gray-700">{{ __('None') }}</span>
                                @endif
                            </td>
                            {{-- Every action affects a user, so empty means their account was deleted --}}
                            <td class="py-3">{{ $entry->targetUser?->name ?? __('deleted user') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Links to the next and previous pages --}}
            <div class="mt-4">{{ $entries->links() }}</div>
        @endif
    </x-card>
</x-app-layout>
