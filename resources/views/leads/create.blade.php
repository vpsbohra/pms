<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold">New Lead</h2>
    </x-slot>

    <div class="col-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body p-6">
                <x-flash />

                <x-panel>
                    <form method="POST" action="{{ route('leads.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-sm mb-1">Job Title</label>
                            <input name="job_title" class="w-full rounded border px-3 py-2" required value="{{ old('job_title') }}">
                            @error('job_title') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                        </div>

                        <div>
                            <label class="block text-sm mb-1">Job Description</label>
                            <textarea name="job_description" rows="4" class="w-full rounded border px-3 py-2">{{ old('job_description') }}</textarea>
                            @error('job_description') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                        </div>

                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm mb-1">Client Name</label>
                                <input name="client_name" class="w-full rounded border px-3 py-2" required value="{{ old('client_name') }}">
                                @error('client_name') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="block text-sm mb-1">Portal</label>
                                <select name="portal" class="w-full rounded border px-3 py-2">
                                    <option value="">-- Select Portal --</option>
                                    @foreach($portals as $p)
                                    <option value="{{ $p }}" @selected(old('portal')===$p)>{{ $p }}</option>
                                    @endforeach
                                </select>
                                @error('portal') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4 mt-2">
                            <div>
                                <label class="block text-sm mb-1">Profile</label>
                                <select name="profile" class="w-full rounded border px-3 py-2">
                                    <option value="">-- Select Profile --</option>
                                    @foreach($profiles as $p)
                                    <option value="{{ $p }}" @selected(old('profile')===$p)>{{ $p }}</option>
                                    @endforeach
                                </select>
                                @error('profile') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>
                            <div>
                                <label class="block text-sm mb-2">Type</label>
                                <label class="inline-flex items-center mr-6">
                                    <input type="radio" name="type" value="invite" class="mr-2"
                                        @checked(old('type','invite')==='invite' )> Invite
                                </label>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="type" value="bid" class="mr-2"
                                        @checked(old('type')==='bid' )> Bid
                                </label>
                                @error('type') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="grid md:grid-cols-2 gap-4 mt-2">
                            <div>
                                <label class="block text-sm mb-1">Budget ($)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    name="budget"
                                    class="w-full rounded border px-3 py-2"
                                    value="{{ old('budget') }}"
                                    placeholder="Enter budget amount">
                                @error('budget') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>

                            <div>
                                <label class="block text-sm mb-1">Priority</label>
                                <select name="priority" class="w-full rounded border px-3 py-2">
                                    <option value="low" @selected(old('priority')==='low' )>Low</option>
                                    <option value="medium" @selected(old('priority', 'medium' )==='medium' )>Medium</option>
                                    <option value="high" @selected(old('priority')==='high' )>High</option>
                                </select>
                                @error('priority') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
                            </div>
                        </div>

                        <div class="pt-2 flex items-center gap-2">
                            <a href="{{ route('kanban.index') }}" class="rounded border px-4 py-2">Cancel</a>
                            <button class="rounded bg-blue-600 px-4 py-2 text-white">Create</button>
                        </div>
                    </form>
                </x-panel>
            </div>
        </div>
    </div>
</x-app-layout>