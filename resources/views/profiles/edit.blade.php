<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">Edit profile</h2>
    </x-slot>

    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-6">
                <x-flash />
                <x-panel>
                    @include('profiles._form', [
                        'profile' => $profile,
                        'action' => route('profiles.update', $profile),
                        'method' => 'PUT',
                    ])
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>
