<div class="space-y-6">
    <div>
        <p class="text-sm font-medium text-amber-600">Administration</p>
        <h1 class="fp-title mt-1">Curriculum ingestion</h1>
        <p class="fp-muted mt-1">Upload a curriculum PDF for extraction and review. Nothing is published automatically.</p>
    </div>

    @if ($message)
        <div class="fp-alert-success">{{ $message }}</div>
    @endif

    <form wire:submit="upload" class="fp-card">
        <div class="fp-card-header">
            <h2 class="fp-section-title">New import</h2>
            <p class="fp-muted mt-0.5">Selected pages are read in chunks and checked against the source.</p>
        </div>
        <div class="fp-card-body space-y-5">
            <div>
                <label for="curriculum-pdf" class="fp-label">Curriculum PDF</label>
                <input id="curriculum-pdf" type="file" accept="application/pdf,.pdf" wire:model="file" class="fp-input">
                <p class="mt-1 text-xs text-slate-500">Maximum {{ number_format(config('documents.max_upload_kilobytes') / 1024) }} MB. File type is checked from its contents.</p>
                @error('file') <p class="fp-error">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="level-group" class="fp-label">Level group</label>
                    <input id="level-group" type="text" wire:model="levelGroup" placeholder="KG, Basic, JHS, SHS..." class="fp-input">
                    @error('levelGroup') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="class-name" class="fp-label">Class</label>
                    <input id="class-name" type="text" wire:model="className" placeholder="e.g. Basic 4" class="fp-input">
                    @error('className') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="subject" class="fp-label">Subject</label>
                    <input id="subject" type="text" wire:model="subject" class="fp-input">
                    @error('subject') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="version" class="fp-label">Version</label>
                    <input id="version" type="text" wire:model="version" placeholder="e.g. 2026" class="fp-input">
                    @error('version') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <fieldset class="grid gap-4 sm:grid-cols-2">
                <legend class="fp-label">PDF page range</legend>
                <div>
                    <label for="page-start" class="fp-label">First page (PDF page number)</label>
                    <input id="page-start" type="number" min="1" wire:model="pageStart" class="fp-input">
                    @error('pageStart') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="page-end" class="fp-label">Last page (leave blank for end of PDF)</label>
                    <input id="page-end" type="number" min="1" wire:model="pageEnd" class="fp-input">
                    @error('pageEnd') <p class="fp-error">{{ $message }}</p> @enderror
                </div>
            </fieldset>

            <div class="fp-alert-warning">
                Extracted descriptions must be checked against the source image. AI output is a draft and this step does not publish it.
            </div>
            <button type="submit" wire:loading.attr="disabled" class="fp-btn-primary">
                <span wire:loading.remove wire:target="upload">Upload and queue extraction</span>
                <span wire:loading wire:target="upload">Uploading...</span>
            </button>
        </div>
    </form>

    <section class="space-y-3" wire:poll.5s>
        <div class="flex items-center justify-between">
            <h2 class="fp-section-title">Imports ({{ $imports->total() }})</h2>
            <span class="fp-badge-slate">Live updates</span>
        </div>
        @forelse ($imports as $import)
            <article wire:key="import-{{ $import->id }}" class="fp-card fp-card-body">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-semibold text-slate-950">{{ $import->curriculum->level_group }} — {{ $import->curriculum->class }} — {{ $import->curriculum->subject }} — {{ $import->curriculum->version }}</h3>
                            <span class="fp-badge-amber">{{ str_replace('_', ' ', $import->status) }}</span>
                        </div>
                        <p class="mt-1 break-all text-sm text-slate-500">{{ $import->original_filename }}</p>
                        @if ($import->page_count > 0)
                            <div class="mt-3">
                                <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-2 rounded-full bg-amber-500" style="width: {{ min(100, (int) round($import->processed_pages / max(1, $import->page_count) * 100)) }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">{{ $import->processed_pages }} / {{ $import->page_count }} selected pages processed</p>
                            </div>
                        @endif
                        @if ($import->error_message)
                            <p class="mt-2 text-sm text-red-700">{{ $import->error_message }}</p>
                        @endif
                        @if ($import->notes)
                            <p class="mt-2 text-sm text-slate-600">{{ $import->notes }}</p>
                        @endif
                    </div>
                    @if (in_array($import->status, ['review', 'published'], true))
                        <a href="{{ route('superadmin.curriculum-imports.review', $import->id) }}" wire:navigate class="fp-btn-secondary shrink-0">
                            {{ $import->status === 'published' ? 'View review' : 'Review rows' }}
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <div class="fp-card fp-card-body text-sm text-slate-500">No curriculum imports yet.</div>
        @endforelse
        <div>{{ $imports->links() }}</div>
    </section>
</div>
