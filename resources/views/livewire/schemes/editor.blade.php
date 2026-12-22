<main class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-blue-700">&larr; Dashboard</a>
        <h1 class="mt-3 text-2xl font-semibold">Weekly scheme</h1>
    </div>

    @if (! $terms->count())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="text-sm">Create a term before editing a weekly scheme.</p>
            <a href="{{ route('terms.create') }}" wire:navigate class="mt-3 inline-block rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white">Create term</a>
        </div>
    @else
        @if ($saved)
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">Week saved.</div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside>
                <label for="term" class="block text-sm font-medium">Term</label>
                <select id="term" wire:model.live="termId" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach ($terms as $termOption)
                        <option value="{{ $termOption->id }}">{{ $termOption->class }} — Week {{ $termOption->weeks()->count() }}</option>
                    @endforeach
                </select>

                <div class="mt-5 rounded-2xl border border-slate-200 bg-white p-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-semibold">Weeks</h2>
                        <button type="button" wire:click="beginNewWeek" class="rounded-lg border border-slate-300 px-2 py-1 text-xs">New</button>
                    </div>
                    <div class="mt-3 space-y-1">
                        @forelse ($weeks as $week)
                            <button type="button" wire:click="loadWeek({{ $week->id }})" class="w-full rounded-lg px-3 py-2 text-left text-sm {{ $weekId === $week->id ? 'bg-blue-50 font-medium text-blue-800' : 'hover:bg-slate-50' }}">
                                Week {{ $week->number }}{{ $week->topic ? ' — '.$week->topic : '' }}
                            </button>
                        @empty
                            <p class="px-2 py-3 text-sm text-slate-500">No weeks yet.</p>
                        @endforelse
                    </div>
                </div>
            </aside>

            <form wire:submit="save" class="space-y-5">
                <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 sm:p-6">
                    <div>
                        <label for="week-number" class="block text-sm font-medium">Week number</label>
                        <input id="week-number" type="number" min="1" max="52" wire:model="weekNumber" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        @error('weekNumber') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="week-ending" class="block text-sm font-medium">Week ending</label>
                        <input id="week-ending" type="date" wire:model="weekEnding" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="topic" class="block text-sm font-medium">Topic</label>
                        <input id="topic" type="text" wire:model="topic" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    </div>
                    <div>
                        <label for="keywords" class="block text-sm font-medium">Keywords</label>
                        <textarea id="keywords" wire:model="keywordsText" rows="4" placeholder="One keyword per line" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label for="resources" class="block text-sm font-medium">Week resources</label>
                        <textarea id="resources" wire:model="resourcesText" rows="4" placeholder="One resource per line" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label for="summary" class="block text-sm font-medium">Summary</label>
                        <textarea id="summary" wire:model="summary" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                    <div>
                        <label for="teacher-note" class="block text-sm font-medium">Teacher note</label>
                        <textarea id="teacher-note" wire:model="teacherNote" rows="4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                    <h2 class="font-semibold">Curriculum items</h2>
                    <p class="mt-1 text-sm text-slate-500">Select the indicators or learning outcomes for this week.</p>
                    @if ($curriculumItems->count())
                        <div class="mt-4 max-h-96 space-y-2 overflow-y-auto">
                            @foreach ($curriculumItems as $item)
                                <label class="flex gap-3 rounded-lg border border-slate-200 p-3">
                                    <input type="checkbox" value="{{ $item->id }}" wire:model="selectedItemIds" class="mt-1 h-4 w-4 shrink-0">
                                    <span class="min-w-0 text-sm">
                                        <span class="font-semibold">{{ $item->code }}</span>
                                        <span class="ml-1 text-slate-500">{{ $item->type }}</span>
                                        <span class="block mt-1">{{ $item->description }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm text-slate-500">This published curriculum has no curriculum items yet.</p>
                    @endif
                </div>

                <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-3 font-medium text-white sm:w-auto">Save week</button>
            </form>
        </div>
    @endif
</main>
