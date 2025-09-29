<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">Portals</h2>
    </x-slot>
    <div class="row">
        <div class="col-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div>
                        <x-flash />

                        <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
                            <form method="GET" class="flex items-center gap-2">
                                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search..."
                                    class="rounded border px-3 py-2 text-sm">
                                <button class="rounded border px-3 py-2 text-sm">Filter</button>
                                @if(($q ?? '') !== '')
                                <a href="{{ route('portals.index') }}" class="text-sm underline">Reset</a>
                                @endif
                            </form>
                            @can('Create Portal')
                            <a href="{{ route('portals.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">New Portal</a>
                            @endcan
                        </div>

                        <x-panel>
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="border-b">
                                        <th class="py-2">Name</th>
                                        <th class="py-2 w-40">Status</th>
                                        <th class="py-2 w-56">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($portals as $portal)
                                    <tr class="border-b">
                                        <td class="py-2">{{ $portal->name }}</td>
                                        <td class="py-2">
                                            @if($portal->status)
                                            <span class="inline-block rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">Active</span>
                                            @else
                                            <span class="inline-block rounded-full bg-slate-100 text-slate-700 px-2 py-0.5 text-xs">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="py-2">
                                            <!-- <a href="{{ route('portals.show', $portal) }}" class="rounded border px-3 py-1 text-sm">View</a> -->
                                            <a href="{{ route('portals.edit', $portal) }}" class="rounded border px-3 py-1 text-sm">Edit</a>
                                            <form method="POST" action="{{ route('portals.destroy', $portal) }}"
                                                onsubmit="return confirm('Delete this portal?')"
                                                class="inline">
                                                @csrf @method('DELETE')
                                                <button class="rounded bg-red-600 px-3 py-1 text-white text-sm">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="py-6 text-center text-sm text-slate-500">No portals yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>

                            <div class="mt-4">{{ $portals->links() }}</div>
                        </x-panel>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 grid-margin stretch-card">
            <div class="card">
                <div class="card-body">
                    <div>
                        <x-flash />

                        <div class="mb-4 flex items-center justify-between gap-3 flex-wrap">
                            <form method="GET" class="flex items-center gap-2">
                                <input type="text" name="query" value="{{ $query ?? '' }}" placeholder="Search..."
                                    class="rounded border px-3 py-2 text-sm">
                                <button class="rounded border px-3 py-2 text-sm">Filter</button>
                                @if(($query ?? '') !== '')
                                <a href="{{ route('profiles.index') }}" class="text-sm underline">Reset</a>
                                @endif
                            </form>
                            @can('Create Profile')
                            <a href="{{ route('profiles.create') }}" class="rounded bg-blue-600 px-4 py-2 text-white">New Profile</a>
                            @endcan
                        </div>

                        <x-panel>
                            <table class="w-full text-left">
                                <thead>
                                    <tr class="border-b">
                                        <th class="py-2">Name</th>
                                        <th class="py-2 w-40">Status</th>
                                        <th class="py-2 w-56">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($profiles as $profile)
                                    <tr class="border-b">
                                        <td class="py-2">{{ $profile->name }}</td>
                                        <td class="py-2">
                                            @if($profile->status)
                                            <span class="inline-block rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">Active</span>
                                            @else
                                            <span class="inline-block rounded-full bg-slate-100 text-slate-700 px-2 py-0.5 text-xs">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="py-2">
                                            <!-- <a href="{{ route('profiles.show', $profile) }}" class="rounded border px-3 py-1 text-sm">View</a> -->
                                            <a href="{{ route('profiles.edit', $profile) }}" class="rounded border px-3 py-1 text-sm">Edit</a>
                                            <form method="POST" action="{{ route('profiles.destroy', $profile) }}"
                                                onsubmit="return confirm('Delete this profile?')"
                                                class="inline">
                                                @csrf @method('DELETE')
                                                <button class="rounded bg-red-600 px-3 py-1 text-white text-sm">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="3" class="py-6 text-center text-sm text-slate-500">No profiles yet.</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>

                            <div class="mt-4">{{ $profiles->links() }}</div>
                        </x-panel>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>