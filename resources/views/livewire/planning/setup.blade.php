<div class="mx-auto max-w-4xl space-y-5">
    <div>
        <h1 class="fp-title">Start planning</h1>
        <p class="fp-muted mt-1">Choose a superadmin-defined academic term, a published curriculum, and how you want your weekly scheme.</p>
    </div>

    @if (! $profiles->count())
        <div class="fp-card fp-card-body">
            <div class="fp-alert-warning">Create a teacher profile before starting a term.</div>
            <a href="{{ route('profiles') }}" wire:navigate class="fp-btn-primary mt-4">Create profile</a>
        </div>
    @elseif (! $globalTerms->count())
        <div class="fp-card fp-card-body">
            <div class="fp-alert-warning">No academic terms have been published yet. The superadmin must add an academic year and its terms first.</div>
        </div>
    @else
        @if ($saved)
            <div class="fp-alert-success">
                {{ $statusMessage }}
                <a href="{{ route('schemes') }}" wire:navigate class="ml-2 font-semibold underline">Open weekly scheme</a>
            </div>
        @endif

        <form wire:submit="save" class="space-y-5">
            <div class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Academic term</h2>
                    <p class="fp-muted mt-0.5">Academic years and terms are set by the superadmin.</p>
                </div>
                <div class="fp-card-body grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="profile" class="fp-label">Profile</label>
                        <select id="profile" wire:model="profileId" class="fp-input">
                            <option value="">Choose profile</option>
                            @foreach ($profiles as $profile)
                                <option value="{{ $profile->id }}">{{ $profile->school }} — {{ $profile->teacher }}</option>
                            @endforeach
                        </select>
                        @error('profileId') <p class="fp-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="global-term" class="fp-label">Term</label>
                        <select id="global-term" wire:model="globalTermId" class="fp-input">
                            <option value="">Choose term</option>
                            @foreach ($globalTerms as $globalTerm)
                                <option value="{{ $globalTerm->id }}">
                                    {{ $globalTerm->academicYear?->name }} — {{ $globalTerm->name }} ({{ $globalTerm->start_date?->format('d M Y') }} to {{ $globalTerm->end_date?->format('d M Y') }})
                                </option>
                            @endforeach
                        </select>
                        @error('globalTermId') <p class="fp-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Class and published curriculum</h2>
                    <p class="fp-muted mt-0.5">Curricula are uploaded and published by the superadmin for everyone to use.</p>
                </div>
                <div class="fp-card-body grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="level" class="fp-label">Level</label>
                        <select id="level" wire:model.live="level" class="fp-input">
                            <option value="">Choose level</option>
                            @foreach ($levels as $levelOption)
                                <option value="{{ $levelOption }}">{{ $levelOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="class" class="fp-label">Class</label>
                        <select id="class" wire:model.live="className" class="fp-input">
                            <option value="">Choose class</option>
                            @foreach ($classes as $classOption)
                                <option value="{{ $classOption }}">{{ $classOption }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="subject" class="fp-label">Subject</label>
                        <select id="subject" wire:model.live="subject" class="fp-input">
                            <option value="">Choose subject</option>
                            @foreach ($subjects as $subjectOption)
                                <option value="{{ $subjectOption }}">{{ $subjectOption }}</option>
                            @endforeach
                        </select>
                        @error('subject') <p class="fp-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="class-size" class="fp-label">Class size</label>
                        <input id="class-size" type="number" min="1" max="500" wire:model="classSize" class="fp-input">
                        @error('classSize') <p class="fp-error">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Lesson days and minutes</h2>
                    <p class="fp-muted mt-0.5">Select teaching days and set the length of each lesson.</p>
                </div>
                <div class="fp-card-body grid gap-3 sm:grid-cols-2">
                    @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3 transition hover:border-amber-300">
                            <input type="checkbox" value="{{ $day }}" wire:model="lessonDays" class="h-4 w-4 rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            <span class="flex-1 text-sm font-medium text-slate-700">{{ $day }}</span>
                            @if (in_array($day, $lessonDays, true))
                                <input type="number" min="1" max="600" wire:model="lessonMinutes.{{ $day }}" placeholder="Minutes" class="fp-input w-24 py-1.5">
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('lessonDays') <p class="fp-error px-5">{{ $message }}</p> @enderror
                @error('lessonMinutes') <p class="fp-error px-5">{{ $message }}</p> @enderror
            </div>

            <div class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Weekly scheme</h2>
                    <p class="fp-muted mt-0.5">Generate one from the curriculum, or upload the weekly scheme you were given.</p>
                </div>
                <div class="fp-card-body space-y-4">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition {{ $schemeChoice === 'generate' ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 hover:border-amber-300' }}">
                            <input type="radio" value="generate" wire:model.live="schemeChoice" class="mt-1 h-4 w-4 text-amber-600 focus:ring-amber-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-950">Generate a weekly scheme</span>
                                <span class="fp-muted mt-0.5 block text-xs">Code builds the weeks from term dates and curriculum order; AI assists with topic names and lesson counts.</span>
                            </span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border p-4 transition {{ $schemeChoice === 'upload' ? 'border-amber-400 bg-amber-50/50' : 'border-slate-200 hover:border-amber-300' }}">
                            <input type="radio" value="upload" wire:model.live="schemeChoice" class="mt-1 h-4 w-4 text-amber-600 focus:ring-amber-500">
                            <span>
                                <span class="block text-sm font-semibold text-slate-950">Upload a given weekly scheme</span>
                                <span class="fp-muted mt-0.5 block text-xs">PDF, DOC, DOCX or TXT. The system reads, saves and flags any codes not in the published curriculum.</span>
                            </span>
                        </label>
                    </div>

                    @if ($schemeChoice === 'upload')
                        <div>
                            <label for="scheme-document" class="fp-label">Weekly scheme document</label>
                            <input id="scheme-document" type="file" wire:model="schemeDocument" accept=".pdf,.doc,.docx,.txt" class="fp-input">
                            <p class="fp-muted mt-1 text-xs">Maximum 20 MB. The document is read and saved for lesson plan generation.</p>
                            @error('schemeDocument') <p class="fp-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </div>

            <button type="submit" class="fp-btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove>Save and prepare weekly scheme</span>
                <span wire:loading>Preparing…</span>
            </button>
        </form>
    @endif
</div>
