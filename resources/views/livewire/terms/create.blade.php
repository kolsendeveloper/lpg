<div class="mx-auto max-w-4xl space-y-5">
    <div>
        <h1 class="fp-title">Create term</h1>
        <p class="fp-muted mt-1">Choose your published curriculum and set the lesson timetable.</p>
    </div>

    @if (! $profiles->count())
        <div class="fp-card fp-card-body">
            <div class="fp-alert-warning">Create a teacher profile before adding a term.</div>
            <a href="{{ route('profiles') }}" wire:navigate class="fp-btn-primary mt-4">Create profile</a>
        </div>
    @else
        @if ($saved)
            <div class="fp-alert-success">
                Term saved.
                <a href="{{ route('schemes') }}" wire:navigate class="ml-2 font-semibold underline">Open weekly scheme</a>
            </div>
        @endif

        <form wire:submit="save" class="space-y-5">
            <div class="fp-card">
                <div class="fp-card-header">
                    <h2 class="fp-section-title">Term details</h2>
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
                    <div>
                        <label for="start-date" class="fp-label">Term start date</label>
                        <input id="start-date" type="date" wire:model="startDate" class="fp-input">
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

            <button type="submit" class="fp-btn-primary">Save term</button>
        </form>
    @endif
</div>
