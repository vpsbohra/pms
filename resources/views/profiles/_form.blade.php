@props(['profile', 'action', 'method' => 'POST'])

<form method="POST" action="{{ $action }}" class="space-y-4">
    @csrf
    @if(!in_array($method, ['POST','GET'])) @method($method) @endif

    <div>
        <label class="block text-sm mb-1">Name</label>
        <input name="name" class="w-full rounded border px-3 py-2"
               value="{{ old('name', $profile->name) }}" required>
        @error('name') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
    </div>

    <div class="flex items-center gap-2">
        <input type="checkbox" id="status" name="status" value="1"
               @checked(old('status', (bool) $profile->status))>
        <label for="status" class="text-sm">Active</label>
        @error('status') <div class="text-red-600 text-sm">{{ $message }}</div> @enderror
    </div>

    <div class="pt-2 flex items-center gap-2">
        <a href="{{ route('portals.index') }}" class="rounded border px-4 py-2">Cancel</a>
        <button class="rounded bg-blue-600 px-4 py-2 text-white">Save</button>
    </div>
</form>
