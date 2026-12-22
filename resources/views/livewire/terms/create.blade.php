<main class="mx-auto max-w-3xl px-4 py-6 sm:px-6">
    <div class="mb-6">
        <a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-medium text-blue-700">&larr; Dashboard</a>
        <h1 class="mt-3 text-2xl font-semibold">Create term</h1>
    </div>

    @if (! $profiles->count())
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="text-sm">Create a teacher profile before adding a term.</p>
            <a href="{{ route('profiles') }}" wire:navigate class="mt-3 inline-block rounded-lg bg-blue-700 px-4 py-2 text-sm font-medium text-white">Create profile</a>
        </div>
    @else
        @if ($saved)
            <div class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                Term saved.
                <a href="{{ route('schemes') }}" wire:navigate class="ml-2 font-medium underline">Open weekly scheme</a>
            </div>
        @endif

        <form wire:submit="save" class="space-y-5">
            <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2 sm:p-6">
                <div class="sm:col-span-2">
                    <label for="profile" class="block text-sm font-medium">Profile</label>
                    <select id="profile" wire:model="profileId" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Choose profile</option>
                        @foreach ($profiles as $profile)
                            <option value="{{ $profile->id }}">{{ $profile->school }}{{ $profile->teacher ? ' — '.$profile->teacher : '' }}</option>
                        @endforeach
                    </select>
                    @error('profileId') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="level" class="block text-sm font-medium">Level</label>
                    <select id="level" wire:model.live="level" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Choose level</option>
                        @foreach ($levels as $levelOption)
                            <option value="{{ $levelOption }}">{{ $levelOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="class" class="block text-sm font-medium">Class</label>
                    <select id="class" wire:model.live="className" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Choose class</option>
                        @foreach ($classes as $classOption)
                            <option value="{{ $classOption }}">{{ $classOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="subject" class="block text-sm font-medium">Subject</label>
                    <select id="subject" wire:model.live="subject" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="">Choose subject</option>
                        @foreach ($subjects as $subjectOption)
                            <option value="{{ $subjectOption }}">{{ $subjectOption }}</option>
                        @endforeach
                    </select>
                    @error('subject') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="class-size" class="block text-sm font-medium">Class size</label>
                    <input id="class-size" type="number" min="1" max="500" wire:model="classSize" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                    @error('classSize') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="start-date" class="block text-sm font-medium">Term start date</label>
                    <input id="start-date" type="date" wire:model="startDate" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6">
                <h2 class="font-semibold">Lesson days and minutes</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'] as $day)
                        <label class="flex items-center gap-3 rounded-lg border border-slate-200 p-3">
                            <input type="checkbox" value="{{ $day }}" wire:model="lessonDays" class="h-4 w-4">
                            <span class="flex-1">{{ $day }}</span>
                            @if (in_array($day, $lessonDays, true))
                                <input type="number" min="1" max="600" wire:model="lessonMinutes.{{ $day }}" placeholder="Minutes" class="w-24 rounded-lg border border-slate-300 px-2 py-1.5">
                            @endif
                        </label>
                    @endforeach
                </div>
                @error('lessonDays') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('lessonMinutes') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-blue-700 px-4 py-3 font-medium text-white sm:w-auto">Save term</button>
        </form>
    @endif
</main>
