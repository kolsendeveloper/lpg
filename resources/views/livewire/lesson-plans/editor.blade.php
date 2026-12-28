<div class="space-y-5">
    <div>
        <h1 class="fp-title">Lesson plans</h1>
        <p class="fp-muted mt-1">Generate a lesson plan from a saved week, edit it, then print or save as PDF.</p>
    </div>

    @if (! $terms->count())
        <div class="fp-card fp-card-body">
            <div class="fp-alert-warning">Save a weekly scheme first before generating lesson plans.</div>
            <a href="{{ route('planning.setup') }}" wire:navigate class="fp-btn-primary mt-4">Start planning</a>
        </div>
    @else
        @if ($saved)
            <div class="fp-alert-success">Lesson plans saved.</div>
        @endif
        @if ($notice)
            <div class="fp-alert-success">{{ $notice }}</div>
        @endif
        @if ($errorNotice)
            <div class="fp-alert-warning">{{ $errorNotice }}</div>
        @endif

        <div class="grid gap-5 lg:grid-cols-[16rem_minmax(0,1fr)]">
            <aside class="space-y-4">
                <div class="fp-card fp-card-body">
                    <label for="term" class="fp-label">Term</label>
                    <select id="term" wire:model.live="termId" class="fp-input">
                        @foreach ($terms as $termOption)
                            <option value="{{ $termOption->id }}">
                                {{ $termOption->parentTerm?->name ?? $termOption->name ?? 'Term' }} — {{ $termOption->class }} {{ $termOption->curriculum?->subject }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="fp-card">
                    <div class="fp-card-header">
                        <h2 class="text-sm font-semibold text-slate-950">Weeks</h2>
                    </div>
                    <div class="space-y-1 p-2">
                        @forelse ($weeks as $weekOption)
                            <button type="button" wire:click="$set('weekId', {{ $weekOption->id }})" class="w-full rounded-lg px-3 py-2 text-left text-sm transition {{ $weekId === $weekOption->id ? 'bg-amber-50 font-semibold text-amber-800' : 'text-slate-600 hover:bg-slate-50' }}">
                                Week {{ $weekOption->number }}{{ $weekOption->topic ? ' — '.$weekOption->topic : '' }}
                                @if ($weekOption->lessons()->exists())
                                    <span class="ml-1 text-xs font-medium text-emerald-700">✓</span>
                                @endif
                            </button>
                        @empty
                            <p class="px-2 py-3 text-sm text-slate-500">No weeks in this term.</p>
                        @endforelse
                    </div>
                </div>
            </aside>

            <div class="space-y-5">
                @if ($week)
                    <div class="fp-card fp-card-body flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Week {{ $week->number }}</p>
                            <h2 class="mt-0.5 text-lg font-semibold text-slate-950">{{ $week->topic ?: 'Weekly lesson plans' }}</h2>
                            <p class="fp-muted mt-0.5 text-xs">
                                {{ $term?->profile?->school }} · {{ $term?->class }} {{ $term?->curriculum?->subject }}
                                @if ($week->week_ending) · Week ending {{ $week->week_ending->format('d M Y') }} @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if (! $lessons)
                                <button type="button" wire:click="generate" wire:loading.attr="disabled" class="fp-btn-primary">Generate lesson plan</button>
                            @else
                                <a href="{{ route('lesson-plans.print', $week->id) }}" target="_blank" class="fp-btn-secondary">Print / PDF</a>
                                <a href="{{ route('lesson-plans.download', $week->id) }}" class="fp-btn-secondary">Download .doc</a>
                            @endif
                        </div>
                    </div>

                    @if ($week->curriculumItems()->count())
                        <div class="fp-card fp-card-body">
                            <p class="fp-label">Approved curriculum items for this week</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($week->curriculumItems as $item)
                                    <span class="fp-badge-slate">{{ $item->code }} — {{ \Illuminate\Support\Str::limit($item->description, 90) }}</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($lessons)
                        <form wire:submit="save" class="space-y-4">
                            @foreach ($lessons as $index => $lesson)
                                <div class="fp-card">
                                    <div class="fp-card-header flex flex-wrap items-center gap-3">
                                        <h3 class="fp-section-title">{{ $lesson['day'] }}</h3>
                                        <div class="ml-auto flex items-center gap-2">
                                            <label for="minutes-{{ $index }}" class="fp-label mb-0">Minutes</label>
                                            <input id="minutes-{{ $index }}" type="number" min="1" max="600" wire:model="lessons.{{ $index }}.minutes" class="fp-input w-24 py-1.5">
                                        </div>
                                    </div>
                                    <div class="fp-card-body grid gap-4 sm:grid-cols-2">
                                        <div class="sm:col-span-2">
                                            <label class="fp-label">Objectives <span class="font-normal text-slate-400">(one per line)</span></label>
                                            <textarea wire:model="lessons.{{ $index }}.objectives" rows="3" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Starter</label>
                                            <textarea wire:model="lessons.{{ $index }}.starter" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Main activity</label>
                                            <textarea wire:model="lessons.{{ $index }}.main" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Plenary</label>
                                            <textarea wire:model="lessons.{{ $index }}.plenary" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Support</label>
                                            <textarea wire:model="lessons.{{ $index }}.support" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Challenge</label>
                                            <textarea wire:model="lessons.{{ $index }}.challenge" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div>
                                            <label class="fp-label">Assessment</label>
                                            <textarea wire:model="lessons.{{ $index }}.assessment" rows="4" class="fp-input"></textarea>
                                        </div>
                                        <div class="sm:col-span-2">
                                            <label class="fp-label">Homework</label>
                                            <textarea wire:model="lessons.{{ $index }}.homework" rows="3" class="fp-input"></textarea>
                                        </div>
                                    </div>
                                    @error("lessons.{$index}.minutes") <p class="fp-error px-5">{{ $message }}</p> @enderror
                                </div>
                            @endforeach

                            <button type="submit" class="fp-btn-primary">Save lesson plans</button>
                        </form>
                    @else
                        <div class="fp-card fp-card-body">
                            <div class="fp-alert-warning">No lesson plan has been generated for this week yet.</div>
                            <button type="button" wire:click="generate" wire:loading.attr="disabled" class="fp-btn-primary mt-4">Generate lesson plan</button>
                        </div>
                    @endif
                @else
                    <div class="fp-card fp-card-body">
                        <p class="fp-muted">Choose a week to view its lesson plan.</p>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
