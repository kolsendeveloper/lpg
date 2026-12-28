<main class="mx-auto max-w-5xl px-4 py-6 sm:px-6">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-blue-700">&larr; Dashboard</a>
        <h1 class="mt-3 text-2xl font-semibold">Curriculum ingestion</h1>
        <p class="mt-2 text-sm text-slate-600">Upload a curriculum PDF for extraction and review. Nothing is published automatically.</p>
    </div>

    @if ($message)
        <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ $message }}</div>
    @endif

    <form wire:submit="upload" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
        <div>
            <label for="curriculum-pdf" class="block text-sm font-medium">Curriculum PDF</label>
            <input id="curriculum-pdf" type="file" accept="application/pdf,.pdf" wire:model="file" class="mt-2 block w-full rounded-lg border border-slate-300 p-2 text-sm">
            <p class="mt-1 text-xs text-slate-500">Maximum {{ number_format(config('documents.max_upload_kilobytes') / 1024) }} MB. File type is checked from its contents.</p>
            @error('file') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="level-group" class="block text-sm font-medium">Level group</label>
                <input id="level-group" type="text" wire:model="levelGroup" placeholder="KG, Basic, JHS, SHS..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('levelGroup') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="class-name" class="block text-sm font-medium">Class</label>
                <input id="class-name" type="text" wire:model="className" placeholder="e.g. Basic 4" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('className') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="subject" class="block text-sm font-medium">Subject</label>
                <input id="subject" type="text" wire:model="subject" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('subject') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="version" class="block text-sm font-medium">Version</label>
                <input id="version" type="text" wire:model="version" placeholder="e.g. 2026" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('version') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <fieldset class="grid gap-4 sm:grid-cols-2">
            <legend class="text-sm font-medium">PDF page range</legend>
            <div>
                <label for="page-start" class="block text-sm text-slate-600">First page (PDF page number)</label>
                <input id="page-start" type="number" min="1" wire:model="pageStart" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('pageStart') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="page-end" class="block text-sm text-slate-600">Last page (leave blank for end of PDF)</label>
                <input id="page-end" type="number" min="1" wire:model="pageEnd" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                @error('pageEnd') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </fieldset>

        <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
            Extracted descriptions must be checked against the source image. AI output is a draft and this step does not publish it.
        </div>
        <button type="submit" wire:loading.attr="disabled" class="w-full rounded-lg bg-blue-700 px-4 py-3 font-medium text-white disabled:opacity-60 sm:w-auto">
            <span wire:loading.remove wire:target="upload">Upload and queue extraction</span>
            <span wire:loading wire:target="upload">Uploading...</span>
        </button>
    </form>

    <section class="mt-8" wire:poll.5s>
        <h2 class="text-lg font-semibold">Imports ({{ $imports->total() }})</h2>
        <div class="mt-3 space-y-3">
            @forelse ($imports as $import)
                <article wire:key="import-{{ $import->id }}" class="rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <h3 class="font-medium">{{ $import->curriculum->level_group }} · {{ $import->curriculum->class }} · {{ $import->curriculum->subject }} · {{ $import->curriculum->version }}</h3>
                            <p class="mt-1 break-all text-sm text-slate-500">{{ $import->original_filename }}</p>
                            <p class="mt-1 text-sm">Status: <span class="font-medium">{{ str_replace('_', ' ', $import->status) }}</span></p>
                            @if ($import->page_count > 0)
                                <progress class="mt-2 h-2 w-full" max="{{ $import->page_count }}" value="{{ $import->processed_pages }}"></progress>
                                <p class="text-xs text-slate-500">{{ $import->processed_pages }} / {{ $import->page_count }} selected pages processed</p>
                            @endif
                            @if ($import->error_message)
                                <p class="mt-2 text-sm text-red-700">{{ $import->error_message }}</p>
                            @endif
                            @if ($import->notes)
                                <p class="mt-2 text-sm text-slate-600">{{ $import->notes }}</p>
                            @endif
                        </div>
                        @if (in_array($import->status, ['review', 'published'], true))
                            <a href="{{ route('admin.curriculum-imports.review', $import->id) }}" wire:navigate class="shrink-0 rounded-lg border border-blue-700 px-4 py-2 text-center text-sm font-medium text-blue-700">
                                {{ $import->status === 'published' ? 'View review' : 'Review rows' }}
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 p-5 text-sm text-slate-500">No curriculum imports yet.</p>
            @endforelse
        </div>
        <div class="mt-4">
            {{ $imports->links() }}
        </div>
    </section>
</main>
