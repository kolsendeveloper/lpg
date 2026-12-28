<main class="mx-auto max-w-7xl px-4 py-6 sm:px-6">
    <div class="mb-6">
        <a href="{{ route('admin.curriculum-imports.index') }}" wire:navigate class="text-sm font-medium text-blue-700">&larr; Imports</a>
        <h1 class="mt-3 text-2xl font-semibold">{{ $import->curriculum->level_group }} · {{ $import->curriculum->class }} · {{ $import->curriculum->subject }}</h1>
        <p class="mt-1 text-sm text-slate-600">Version {{ $import->curriculum->version }} · status: {{ str_replace('_', ' ', $import->status) }}</p>
    </div>

    @if ($import->error_message)
        <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $import->error_message }}</div>
    @endif

    @if (in_array($import->status, ['processing', 'queued', 'validating'], true))
        <div class="mb-5 rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" wire:poll.5s>
            Processing selected pages: {{ $import->processed_pages }} / {{ $import->page_count }}.
        </div>
    @endif

    <div class="mb-5 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
        Compare every proposed description and code with the source page. The AI is instructed to copy exactly, but this cannot be guaranteed automatically.
        Rows with automatic-check problems cannot be approved until corrected or rejected.
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(20rem,0.7fr)]">
        <section class="min-w-0">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold">Extracted rows</h2>
                <span class="text-sm text-slate-500">{{ $rows->total() }} rows</span>
            </div>
            <div class="mt-3 space-y-2">
                @forelse ($rows as $row)
                    <button type="button" wire:key="row-{{ $row->id }}" wire:click="loadRow({{ $row->id }})" class="w-full rounded-xl border p-3 text-left {{ $selectedRowId === $row->id ? 'border-blue-500 bg-blue-50' : 'border-slate-200 bg-white' }}">
                        <span class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold">{{ $row->code ?: 'Missing code' }}</span>
                            <span class="rounded-full bg-slate-100 px-2 py-1 text-xs">{{ $row->status }}</span>
                        </span>
                        <span class="mt-1 block text-sm">{{ \Illuminate\Support\Str::limit($row->description ?? 'Missing description', 180) }}</span>
                        <span class="mt-1 block text-xs text-slate-500">Page {{ $row->source_page ?? 'unknown' }} · {{ $row->type ?? 'unknown type' }}</span>
                        @if ($row->problems)
                            <span class="mt-2 block text-sm text-red-700">{{ $row->problems }}</span>
                        @endif
                    </button>
                @empty
                    <p class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-500">No rows were returned by extraction.</p>
                @endforelse
            </div>
            <div class="mt-4">
                {{ $rows->links() }}
            </div>

            @if ($import->status === 'review')
                <button type="button" wire:click="publish" wire:confirm="Publish only the approved rows and make this curriculum available to teachers?" class="mt-5 w-full rounded-lg bg-green-700 px-4 py-3 font-medium text-white sm:w-auto">
                    Publish approved rows
                </button>
                @error('publish') <p class="mt-2 text-sm text-red-700">{{ $message }}</p> @enderror
            @elseif ($import->status === 'published')
                <p class="mt-5 rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">This curriculum has been published and is read-only here.</p>
            @endif
        </section>

        <aside class="min-w-0 space-y-4">
            <section class="rounded-2xl border border-slate-200 bg-white p-4">
                <h2 class="font-semibold">Source pages</h2>
                <div class="mt-3 flex items-center justify-between gap-3">
                    <button type="button" wire:click="previousPageImage" @disabled($previousPageNumber === null) class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:opacity-50">
                        Previous page
                    </button>
                    <span class="text-center text-sm text-slate-600">
                        Page {{ $selectedPageNumber ?? '—' }} of {{ $import->page_end ?? $import->page_start }}
                        @if ($selectedPage)
                            · {{ $selectedPage->row_count }} rows
                        @endif
                    </span>
                    <button type="button" wire:click="nextPageImage" @disabled($nextPageNumber === null) class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm disabled:opacity-50">
                        Next page
                    </button>
                </div>
                @if ($selectedPage?->problems)
                    <p class="mt-3 text-sm text-amber-800">{{ $selectedPage->problems }}</p>
                @endif
                @if ($selectedPage?->image_path)
                    <img src="{{ route('admin.curriculum-imports.pages.show', [$import->id, $selectedPage->page_number]) }}" alt="Source PDF page {{ $selectedPage->page_number }}" class="mt-4 max-h-[70vh] w-full rounded-lg border border-slate-200 object-contain">
                @else
                    <p class="mt-4 text-sm text-slate-500">This page preview is not available yet.</p>
                @endif
                @if ($selectedPage?->extracted_text)
                    <details class="mt-4">
                        <summary class="cursor-pointer text-sm font-medium">Extracted PDF text</summary>
                        <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-xs">{{ $selectedPage->extracted_text }}</pre>
                    </details>
                @endif
            </section>

            @if ($selectedRow && $import->status === 'review')
                <section class="rounded-2xl border border-slate-200 bg-white p-4">
                    <h2 class="font-semibold">Edit row {{ $selectedRow->code }}</h2>
                    <form wire:submit="saveRow" class="mt-4 space-y-3">
                        <div>
                            <label for="row-strand" class="block text-sm font-medium">Strand</label>
                            <input id="row-strand" type="text" wire:model="strand" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div>
                            <label for="row-sub-strand" class="block text-sm font-medium">Sub-strand</label>
                            <input id="row-sub-strand" type="text" wire:model="subStrand" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="row-type" class="block text-sm font-medium">Type</label>
                                <select id="row-type" wire:model="type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                                    <option value="">Choose type</option>
                                    <option value="indicator">Indicator</option>
                                    <option value="learning outcome">Learning outcome</option>
                                </select>
                            </div>
                            <div>
                                <label for="row-source-page" class="block text-sm font-medium">Source page</label>
                                <input id="row-source-page" type="number" min="1" wire:model="sourcePage" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="row-code" class="block text-sm font-medium">Code</label>
                                <input id="row-code" type="text" wire:model="code" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                            <div>
                                <label for="row-parent-code" class="block text-sm font-medium">Parent code</label>
                                <input id="row-parent-code" type="text" wire:model="parentCode" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                            </div>
                        </div>
                        <div>
                            <label for="row-description" class="block text-sm font-medium">Description (verify exact wording)</label>
                            <textarea id="row-description" wire:model="description" rows="6" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
                        </div>
                        <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-2.5 font-medium">Save edits and rerun checks</button>
                    </form>
                    <div class="mt-3 grid grid-cols-2 gap-3">
                        <button type="button" wire:click="approveRow" wire:confirm="Approve this row after checking it against the source?" class="rounded-lg bg-green-700 px-3 py-2.5 text-sm font-medium text-white">Approve</button>
                        <button type="button" wire:click="rejectRow" wire:confirm="Reject this extracted row?" class="rounded-lg bg-red-700 px-3 py-2.5 text-sm font-medium text-white">Reject</button>
                    </div>
                    @error('selectedRowId') <p class="mt-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    @if ($selectedRow->problems)
                        <p class="mt-3 text-sm text-red-700">{{ $selectedRow->problems }}</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</main>
