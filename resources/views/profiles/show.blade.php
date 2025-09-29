<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">View profile</h2>
    </x-slot>

    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-6">
                <x-flash />
                <x-panel>
                    <div class="space-y-4">
                        <div>
                            <div class="text-sm text-slate-500">Name</div>
                            <div class="text-base">{{ $profile->name }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-slate-500">Status</div>
                            <div class="text-base">{{ $profile->status ? 'Active' : 'Inactive' }}</div>
                        </div>
                        <div class="pt-2">
                            <a href="{{ route('profiles.edit', $profile) }}" class="rounded bg-blue-600 px-4 py-2 text-white">Edit</a>
                            <a href="{{ route('profiles.index') }}" class="rounded border px-4 py-2">Back</a>
                        </div>
                    </div>
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>
