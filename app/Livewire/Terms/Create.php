<?php

namespace App\Livewire\Terms;

use App\Models\Curriculum;
use App\Models\Term;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Create extends Component
{
    public ?int $profileId = null;

    public string $level = '';

    public string $className = '';

    public string $subject = '';

    public ?int $curriculumId = null;

    public int $classSize = 30;

    public string $startDate = '';

    public array $lessonDays = [];

    public array $lessonMinutes = [];

    public bool $saved = false;

    public ?int $termId = null;

    public function mount(): void
    {
        $profile = auth()->user()->profiles()->latest('id')->first();
        $this->profileId = $profile?->id;
        $this->startDate = now()->toDateString();
    }

    public function updatedLevel(): void
    {
        $this->className = '';
        $this->subject = '';
        $this->curriculumId = null;
    }

    public function updatedClassName(): void
    {
        $this->subject = '';
        $this->curriculumId = null;
    }

    public function updatedSubject(): void
    {
        $this->curriculumId = $this->matchingCurriculum()?->id;
    }

    public function matchingCurriculum(): ?Curriculum
    {
        if ($this->level === '' || $this->className === '' || $this->subject === '') {
            return null;
        }

        return Curriculum::query()
            ->where('status', 'available')
            ->where('level_group', $this->level)
            ->where('class', $this->className)
            ->where('subject', $this->subject)
            ->latest('id')
            ->first();
    }

    public function save(): mixed
    {
        $this->saved = false;
        $this->curriculumId = $this->matchingCurriculum()?->id;

        $this->validate([
            'profileId' => ['required', 'integer'],
            'level' => ['required', 'string'],
            'className' => ['required', 'string'],
            'subject' => ['required', 'string'],
            'classSize' => ['required', 'integer', 'min:1', 'max:500'],
            'startDate' => ['required', 'date'],
            'lessonDays' => ['required', 'array', 'min:1'],
        ]);

        if (! $this->curriculumId) {
            $this->addError('subject', 'No published curriculum matches this level, class and subject.');

            return null;
        }

        if (! auth()->user()->profiles()->whereKey($this->profileId)->exists()) {
            abort(403);
        }

        foreach ($this->lessonDays as $day) {
            $minutes = (int) ($this->lessonMinutes[$day] ?? 0);
            if ($minutes < 1 || $minutes > 600) {
                $this->addError('lessonMinutes', "Set valid minutes for {$day}.");

                return null;
            }
        }

        $term = Term::create([
            'user_id' => auth()->id(),
            'profile_id' => $this->profileId,
            'curriculum_id' => $this->curriculumId,
            'class' => $this->className,
            'class_size' => $this->classSize,
            'start_date' => $this->startDate,
            'lesson_days' => array_values($this->lessonDays),
            'lesson_minutes' => $this->lessonMinutes,
        ]);

        $this->termId = $term->id;
        $this->saved = true;

        return null;
    }

    public function render(): View
    {
        $profiles = auth()->user()->profiles()->orderBy('school')->get();
        $published = Curriculum::query()->where('status', 'available')->orderBy('level_group')->orderBy('class')->orderBy('subject')->get();
        $levels = $published->pluck('level_group')->unique()->sort()->values();
        $classes = $published->where('level_group', $this->level)->pluck('class')->unique()->sort()->values();
        $subjects = $published
            ->where('level_group', $this->level)
            ->where('class', $this->className)
            ->pluck('subject')
            ->unique()
            ->sort()
            ->values();

        return view('livewire.terms.create', compact('profiles', 'levels', 'classes', 'subjects'));
    }
}
