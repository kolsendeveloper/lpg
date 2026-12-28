<div class="mx-auto max-w-4xl space-y-5">
    <div>
        <h1 class="fp-title">Teacher profile</h1>
        <p class="fp-muted mt-1">Describe your school, environment and available resources so plans fit your classroom.</p>
    </div>

    @if ($saved)
        <div class="fp-alert-success">Profile saved.</div>
    @endif

    <form wire:submit="save" class="space-y-5">
        <div class="fp-card">
            <div class="fp-card-header">
                <h2 class="fp-section-title">School &amp; community</h2>
            </div>
            <div class="fp-card-body grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="school" class="fp-label">School</label>
                    <input id="school" type="text" wire:model="school" class="fp-input">
                    @error('school') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher" class="fp-label">Teacher name</label>
                    <input id="teacher" type="text" wire:model="teacher" class="fp-input">
                </div>
                <div>
                    <label for="circuit" class="fp-label">Circuit</label>
                    <input id="circuit" type="text" wire:model="circuit" class="fp-input">
                </div>
                <div>
                    <label for="district" class="fp-label">District</label>
                    <input id="district" type="text" wire:model="district" class="fp-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="community-type" class="fp-label">Community type</label>
                    <input id="community-type" type="text" wire:model="communityType" placeholder="Urban, rural, peri-urban..." class="fp-input">
                </div>
                <div class="sm:col-span-2">
                    <label for="local-context" class="fp-label">Local context</label>
                    <textarea id="local-context" wire:model="localContext" rows="4" class="fp-input"></textarea>
                </div>
            </div>
        </div>

        <div class="fp-card">
            <div class="fp-card-header flex items-center justify-between gap-3">
                <div>
                    <h2 class="fp-section-title">Resources</h2>
                    <p class="fp-muted mt-0.5">List materials and how many are available.</p>
                </div>
                <button type="button" wire:click="addResource" class="fp-btn-secondary shrink-0">Add resource</button>
            </div>
            <div class="fp-card-body space-y-3">
                @foreach ($resources as $index => $resource)
                    <div class="grid grid-cols-[minmax(0,1fr)_6rem_auto] gap-2">
                        <input type="text" wire:model="resources.{{ $index }}.name" placeholder="Resource" aria-label="Resource name" class="fp-input">
                        <input type="number" min="1" wire:model="resources.{{ $index }}.quantity" aria-label="Resource quantity" class="fp-input">
                        <button type="button" wire:click="removeResource({{ $index }})" class="fp-btn-ghost text-red-600" aria-label="Remove resource">&times;</button>
                    </div>
                    @error("resources.$index.name") <p class="fp-error">{{ $message }}</p> @enderror
                    @error("resources.$index.quantity") <p class="fp-error">{{ $message }}</p> @enderror
                @endforeach
            </div>
        </div>

        <div class="fp-card">
            <div class="fp-card-header">
                <h2 class="fp-section-title">Special needs</h2>
                <p class="fp-muted mt-0.5">Enter one need per line.</p>
            </div>
            <div class="fp-card-body">
                <textarea id="special-needs" wire:model="specialNeedsText" rows="5" class="fp-input"></textarea>
            </div>
        </div>

        <button type="submit" class="fp-btn-primary">Save profile</button>
    </form>
</div>
