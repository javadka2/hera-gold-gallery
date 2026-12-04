<x-app-layout :title="__('Users')">
    <x-show-message-bags />
    <x-user-guide-link source="management/system/users/users.md" />
    <div class="card bg-base-100 shadow-xl">
        <div class="card-body">
            <div class="card-actions">
            </div>
            <div class="overflow-auto">
                <table class="table w-full mt-4">
                    <thead>
                        <tr>
                            <th class="px-4 py-2">{{ __('Name') }}</th>
                            <th class="px-4 py-2">{{ __('Email') }}</th>
                            <th class="px-4 py-2">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td class="px-4 py-2">{{ $user->name }}</td>
                                <td class="px-4 py-2">{{ $user->email }}</td>
                                <td class="px-4 py-2">
                                    <div class="inline-flex gap-2">
                                        @can('access-super-admin-panel')
                                            <a href="{{ route('users.show', $user) }}" class="btn btn-sm btn-ghost text-blue-600 hover:text-blue-900">{{ __('View') }}</a>
                                        @endcan
                                        @can('users.edit')
                                            <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-ghost text-yellow-600 hover:text-yellow-900">{{ __('Edit') }}</a>
                                        @endcan
                                        @can('users.destroy')
                                            <form action="{{ route('users.destroy', $user) }}" method="post" class="inline" onsubmit="return confirm('{{ __('Are you sure you want to delete this user?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-ghost text-red-600 hover:text-red-900">{{ __('Delete') }}</button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {!! $users->links() !!}
        </div>
    </div>
</x-app-layout>
