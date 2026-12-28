<div class="space-y-5">
    <div>
        <a href="{{ route('superadmin.curriculum-imports.index') }}" wire:navigate class="text-sm font-medium text-amber-700 hover:text-amber-800">&larr; Back to imports</a>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="fp-title">{{ $import->curriculum->level_group }} — {{ $import->curriculum->class }} — {{ $import->curriculum->subject }}</h1>
            <span class="fp-badge-amber">v{{ $import->curriculum->version }}</span>
            <span class="fp-badge-slate">{{ str_replace('_', ' ', $import->status) }}</span>
        </div>
    </div>

    @if ($import->error_message)
        <div class="fp-alert-danger">{{ $import->error_message }}</div>
    @endif

    @if (in_array($import->status, ['processing', 'queued', 'validating'], true))
        <div class="fp-alert-info" wire:poll.5s>
            Processing selected pages: {{ $import->processed_pages }} / {{ $import->page_count }}.
        </div>
    @endif

    <div class="fp-alert-warning">
        Compare every proposed description and code with the source page. The AI is instructed to copy exactly, but this cannot be guaranteed automatically.
        Rows with automatic-check problems cannot be approved until corrected or rejected.
    </div>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,1.3fr)_minmax(20rem,0.7fr)]">
        <section class="min-w-0 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="fp-section-title">Extracted rows</h2>
                <span class="fp-badge-slate">{{ $rows->total() }} rows</span>
            </div>
            <div class="space-y-2">
                @forelse ($rows as $row)
                    <button type="button" wire:key="row-{{ $row->id }}" wire:click="loadRow({{ $row->id }})" class="w-full rounded-xl border p-3 text-left transition {{ $selectedRowId === $row->id ? 'border-amber-500 bg-amber-50/50 ring-1 ring-amber-500/20' : 'border-slate-200 bg-white hover:border-amber-300' }}">
                        <span class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-semibold text-slate-950">{{ $row->code ?: 'Missing code' }}</span>
                            <span class="fp-badge-slate">{{ $row->status }}</span>
                        </span>
                        <span class="mt-1 block text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($row->description ?? 'Missing description', 180) }}</span>
                        <span class="mt-1 block text-xs text-slate-500">Page {{ $row->source_page ?? 'unknown' }} — {{ $row->type ?? 'unknown type' }}</span>
                        @if ($row->problems)
                            <span class="mt-2 block text-sm text-red-700">{{ $row->problems }}</span>
                        @endif
                    </button>
                @empty
                    <div class="fp-card fp-card-body text-sm text-slate-500">No rows were returned by extraction.</div>
                @endforelse
            </div>
            <div>{{ $rows->links() }}</div>

            @if ($import->status === 'review')
                <button type="button" wire:click="publish" wire:confirm="Publish only the approved rows and make this curriculum available to teachers?" class="fp-btn-success">
                    Publish approved rows
                </button>
                @error('publish') <p class="fp-error">{{ $message }}</p> @enderror
            @elseif ($import->status === 'published')
                <div class="fp-alert-success">This curriculum has been published and is read-only here.</div>
            @endif
        </section>

        <aside class="min-w-0 space-y-4">
            <section class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Source pages</h2>
                </div>
                <div class="fp-card-body">
                    <div class="flex items-center justify-between gap-3">
                        <button type="button" wire:click="previousPageImage" @disabled($previousPageNumber === null) class="fp-btn-secondary px-3 py-1.5 text-xs">Previous page</button>
                        <span class="text-center text-sm text-slate-600">
                            Page {{ $selectedPageNumber ?? '?' }} of {{ $import->page_end ?? $import->page_start }}
                            @if ($selectedPage) — {{ $selectedPage->row_count }} rows @endif
                        </span>
                        <button type="button" wire:click="nextPageImage" @disabled($nextPageNumber === null) class="fp-btn-secondary px-3 py-1.5 text-xs">Next page</button>
                    </div>
                    @if ($selectedPage?->problems)
                        <p class="mt-3 text-sm text-amber-800">{{ $selectedPage->problems }}</p>
                    @endif
                    @if ($selectedPage?->image_path)
                        <img src="{{ route('superadmin.curriculum-imports.pages.show', [$import->id, $selectedPage->page_number]) }}" alt="Source PDF page {{ $selectedPage->page_number }}" class="mt-4 max-h-[70vh] w-full rounded-lg border border-slate-200 object-contain">
                    @else
                        <p class="mt-4 text-sm text-slate-500">This page preview is not available yet.</p>
                    @endif
                    @if ($selectedPage?->extracted_text)
                        <details class="mt-4">
                            <summary class="cursor-pointer text-sm font-medium text-slate-700">Extracted PDF text</summary>
                            <pre class="mt-2 max-h-64 overflow-auto whitespace-pre-wrap rounded-lg bg-slate-50 p-3 text-xs">{{ $selectedPage->extracted_text }}</pre>
                        </details>
                    @endif
                </div>
            </section>

            @if ($selectedRow && $import->status === 'review')
                <section class="fp-card">
                    <div class="fp-card-header">
                        <h2 class="fp-section-title">Edit row {{ $selectedRow->code }}</h2>
                    </div>
                    <div class="fp-card-body space-y-4">
                        <form wire:submit="saveRow" class="space-y-3">
                            <div>
                                <label for="row-strand" class="fp-label">Strand</label>
                                <input id="row-strand" type="text" wire:model="strand" class="fp-input">
                            </div>
                            <div>
                                <label for="row-sub-strand" class="fp-label">Sub-strand</label>
                                <input id="row-sub-strand" type="text" wire:model="subStrand" class="fp-input">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="row-type" class="fp-label">Type</label>
                                    <select id="row-type" wire:model="type" class="fp-input">
                                        <option value="">Choose type</option>
                                        <option value="indicator">Indicator</option>
                                        <option value="learning outcome">Learning outcome</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="row-source-page" class="fp-label">Source page</label>
                                    <input id="row-source-page" type="number" min="1" wire:model="sourcePage" class="fp-input">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="row-code" class="fp-label">Code</label>
                                    <input id="row-code" type="text" wire:model="code" class="fp-input">
                                </div>
                                <div>
                                    <label for="row-parent-code" class="fp-label">Parent code</label>
                                    <input id="row-parent-code" type="text" wire:model="parentCode" class="fp-input">
                                </div>
                            </div>
                            <div>
                                <label for="row-description" class="fp-label">Description (verify exact wording)</label>
                                <textarea id="row-description" wire:model="description" rows="6" class="fp-input"></textarea>
                            </div>
                            <button type="submit" class="fp-btn-secondary w-full">Save edits and rerun checks</button>
                        </form>
                        <div class="grid grid-cols-2 gap-3">
                            <button type="button" wire:click="approveRow" wire:confirm="Approve this row after checking it against the source?" class="fp-btn-success">Approve</button>
                            <button type="button" wire:click="rejectRow" wire:confirm="Reject this extracted row?" class="fp-btn-danger">Reject</button>
                        </div>
                        @error('selectedRowId') <p class="fp-error">{{ $message }}</p> @enderror
                        @if ($selectedRow->problems)
                            <p class="text-sm text-red-700">{{ $selectedRow->problems }}</p>
                        @endif
                    </div>
                </section>
            @endif
        </aside>
    </div>
</div>
