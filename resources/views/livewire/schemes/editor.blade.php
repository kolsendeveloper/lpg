<div class="space-y-5">
    <div>
        <h1 class="fp-title">Weekly scheme</h1>
        <p class="fp-muted mt-1">Review your saved weekly scheme, adjust weeks, and generate lesson plans.</p>
    </div>

    @if (! $terms->count())
        <div class="fp-card fp-card-body">
            <div class="fp-alert-warning">Start planning before editing a weekly scheme.</div>
            <a href="{{ route('planning.setup') }}" wire:navigate class="fp-btn-primary mt-4">Start planning</a>
        </div>
    @else
        @if ($saved)
            <div class="fp-alert-success">Week saved.</div>
        @endif
        @if ($notice)
            <div class="fp-alert-success">{{ $notice }} <a href="{{ route('lesson-plans') }}" wire:navigate class="font-semibold underline">Lesson plans</a></div>
        @endif
        @if ($errorNotice)
            <div class="fp-alert-warning">{{ $errorNotice }}</div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <aside class="space-y-4">
                <div class="fp-card fp-card-body">
                    <label for="term" class="fp-label">Term</label>
                    <select id="term" wire:model.live="termId" class="fp-input">
                        @foreach ($terms as $termOption)
                            <option value="{{ $termOption->id }}">
                                {{ $termOption->parentTerm?->name ?? $termOption->name ?? 'Term' }} — {{ $termOption->class }} {{ $termOption->curriculum?->subject }} ({{ $termOption->weeks()->count() }} weeks)
                            </option>
                        @endforeach
                    </select>
                    <div class="mt-3 space-y-1 border-t border-slate-100 pt-3 text-xs text-slate-600">
                        <p><span class="font-semibold text-slate-800">Scheme:</span> {{ ucfirst(str_replace('_', ' ', $term?->scheme_status ?? 'pending')) }}</p>
                        <p><span class="font-semibold text-slate-800">Source:</span> {{ $term?->scheme_source === 'uploaded' ? 'Uploaded document' : 'Generated' }}</p>
                        @if ($term?->scheme_notes)
                            <p class="pt-1 leading-relaxed">{{ $term->scheme_notes }}</p>
                        @endif
                    </div>
                    <a href="{{ route('lesson-plans') }}" wire:navigate class="fp-btn-secondary mt-3 w-full justify-center">Open lesson plans</a>
                </div>

                <div class="fp-card">
                    <div class="fp-card-header flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-950">Weeks</h2>
                        <button type="button" wire:click="beginNewWeek" class="fp-btn-secondary px-2.5 py-1 text-xs">New</button>
                    </div>
                    <div class="space-y-1 p-2">
                        @forelse ($weeks as $week)
                            <div class="rounded-lg transition {{ $weekId === $week->id ? 'bg-amber-50' : 'hover:bg-slate-50' }}">
                                <button type="button" wire:click="loadWeek({{ $week->id }})" class="w-full px-3 py-2 text-left text-sm {{ $weekId === $week->id ? 'font-semibold text-amber-800' : 'text-slate-600' }}">
                                    Week {{ $week->number }}{{ $week->topic ? ' — '.$week->topic : '' }}
                                </button>
                                <div class="flex items-center justify-between gap-2 px-3 pb-2 text-xs">
                                    <span class="fp-badge-slate">{{ $week->source }}</span>
                                    @if ($week->lessons()->where('is_ai_generated', true)->exists())
                                        <span class="font-medium text-emerald-700">Lesson plan ready</span>
                                    @else
                                        <button type="button" wire:click="generateLessonPlan({{ $week->id }})" wire:loading.attr="disabled" class="font-semibold text-amber-700 hover:underline">Generate lesson plan</button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <p class="px-2 py-3 text-sm text-slate-500">No weeks yet. Your scheme is still being prepared, or you can add a week manually.</p>
                        @endforelse
                    </div>
                </div>
            </aside>

            <form wire:submit="save" class="space-y-5">
                <div class="fp-card">
                    <div class="fp-card-header">
                        <h2 class="fp-section-title">Week details</h2>
                    </div>
                    <div class="fp-card-body grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="week-number" class="fp-label">Week number</label>
                            <input id="week-number" type="number" min="1" max="52" wire:model="weekNumber" class="fp-input">
                            @error('weekNumber') <p class="fp-error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="week-ending" class="fp-label">Week ending</label>
                            <input id="week-ending" type="date" wire:model="weekEnding" class="fp-input">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="topic" class="fp-label">Topic</label>
                            <input id="topic" type="text" wire:model="topic" class="fp-input">
                        </div>
                        <div>
                            <label for="keywords" class="fp-label">Keywords</label>
                            <textarea id="keywords" wire:model="keywordsText" rows="4" placeholder="One keyword per line" class="fp-input"></textarea>
                        </div>
                        <div>
                            <label for="resources" class="fp-label">Week resources</label>
                            <textarea id="resources" wire:model="resourcesText" rows="4" placeholder="One resource per line" class="fp-input"></textarea>
                        </div>
                        <div>
                            <label for="summary" class="fp-label">Summary</label>
                            <textarea id="summary" wire:model="summary" rows="4" class="fp-input"></textarea>
                        </div>
                        <div>
                            <label for="teacher-note" class="fp-label">Teacher note</label>
                            <textarea id="teacher-note" wire:model="teacherNote" rows="4" class="fp-input"></textarea>
                        </div>
                    </div>
                </div>

                <div class="fp-card">
                    <div class="fp-card-header">
                        <h2 class="fp-section-title">Curriculum items</h2>
                        <p class="fp-muted mt-0.5">Select the indicators or learning outcomes for this week.</p>
                    </div>
                    <div class="fp-card-body">
                        @if ($curriculumItems->count())
                            <div class="max-h-96 space-y-2 overflow-y-auto">
                                @foreach ($curriculumItems as $item)
                                    <label class="flex gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-amber-300">
                                        <input type="checkbox" value="{{ $item->id }}" wire:model="selectedItemIds" class="mt-1 h-4 w-4 shrink-0 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                                        <span class="min-w-0 text-sm">
                                            <span class="font-semibold text-slate-950">{{ $item->code }}</span>
                                            <span class="fp-badge-slate ml-2">{{ $item->type }}</span>
                                            <span class="mt-1 block text-slate-600">{{ $item->description }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <p class="fp-muted">This published curriculum has no curriculum items yet.</p>
                        @endif
                    </div>
                </div>

                <button type="submit" class="fp-btn-primary">Save week</button>
            </form>
        </div>
    @endif
</div>
