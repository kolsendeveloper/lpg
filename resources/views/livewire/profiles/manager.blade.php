<main class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-blue-700">&larr; Dashboard</a>
        <h1 class="mt-3 text-2xl font-semibold">Teacher profile</h1>
    </div>

    @if ($saved)
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">Profile saved.</div>
    @endif

    <form wire:submit="save" class="space-y-5">
        <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 sm:p-6">
            <div>
                <label for="school" class="block text-sm font-medium">School</label>
                <input id="school" type="text" wire:model="school" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('school') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="teacher" class="block text-sm font-medium">Teacher name</label>
                <input id="teacher" type="text" wire:model="teacher" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="circuit" class="block text-sm font-medium">Circuit</label>
                <input id="circuit" type="text" wire:model="circuit" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label for="district" class="block text-sm font-medium">District</label>
                <input id="district" type="text" wire:model="district" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label for="community-type" class="block text-sm font-medium">Community type</label>
                <input id="community-type" type="text" wire:model="communityType" placeholder="Urban, rural, peri-urban..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="sm:col-span-2">
                <label for="local-context" class="block text-sm font-medium">Local context</label>
                <textarea id="local-context" wire:model="localContext" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Resources</h2>
                <button type="button" wire:click="addResource" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">Add resource</button>
            </div>
            <div class="mt-4 space-y-3">
                @foreach ($resources as $index => $resource)
                    <div class="grid grid-cols-[minmax(0,1fr)_5rem_auto] gap-2">
                        <input type="text" wire:model="resources.{{ $index }}.name" placeholder="Resource" aria-label="Resource name" class="rounded-lg border border-slate-300 px-3 py-2">
                        <input type="number" min="1" wire:model="resources.{{ $index }}.quantity" aria-label="Resource quantity" class="rounded-lg border border-slate-300 px-3 py-2">
                        <button type="button" wire:click="removeResource({{ $index }})" class="rounded-lg px-2 text-red-600" aria-label="Remove resource">&times;</button>
                    </div>
                    @error("resources.$index.name") <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    @error("resources.$index.quantity") <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @endforeach
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
            <label for="special-needs" class="block font-medium">Special needs</label>
            <p class="mt-1 text-sm text-slate-500">Enter one need per line.</p>
            <textarea id="special-needs" wire:model="specialNeedsText" rows="5" class="mt-3 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
        </div>

        <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-3 font-medium text-white sm:w-auto">Save profile</button>
    </form>
</main>
