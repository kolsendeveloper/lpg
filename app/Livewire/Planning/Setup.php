<?php

namespace App\Livewire\Planning;

use App\Jobs\GenerateWeeklyScheme;
use App\Jobs\ImportUploadedScheme;
use App\Models\AcademicYear;
use App\Models\Curriculum;
use App\Models\Term;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class Setup extends Component
{
    use WithFileUploads;

    public ?int $profileId = null;

    public ?int $globalTermId = null;

    public string $level = '';

    public string $className = '';

    public string $subject = '';

    public ?int $curriculumId = null;

    public int $classSize = 30;

    public array $lessonDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];

    public array $lessonMinutes = [
        'Monday' => 40,
        'Tuesday' => 40,
        'Wednesday' => 40,
        'Thursday' => 40,
        'Friday' => 40,
    ];

    public string $schemeChoice = 'generate';

    public $schemeDocument = null;

    public bool $saved = false;

    public ?int $createdTermId = null;

    public string $statusMessage = '';

    public function mount(): void
    {
        $profile = auth()->user()->profiles()->latest('id')->first();
        $this->profileId = $profile?->id;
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

    public function updatedSchemeChoice(): void
    {
        if ($this->schemeChoice !== 'upload') {
            $this->schemeDocument = null;
        }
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
            'globalTermId' => ['required', 'integer', Rule::exists('terms', 'id')->whereNull('user_id')],
            'level' => ['required', 'string'],
            'className' => ['required', 'string'],
            'subject' => ['required', 'string'],
            'classSize' => ['required', 'integer', 'min:1', 'max:500'],
            'lessonDays' => ['required', 'array', 'min:1'],
            'schemeChoice' => ['required', Rule::in(['generate', 'upload'])],
            'schemeDocument' => [
                Rule::requiredIf($this->schemeChoice === 'upload'),
                'nullable',
                'file',
                'max:20480',
                'mimes:pdf,doc,docx,txt',
            ],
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

        $globalTerm = Term::query()
            ->whereNull('user_id')
            ->whereKey($this->globalTermId)
            ->firstOrFail();

        $term = Term::create([
            'user_id' => auth()->id(),
            'academic_year_id' => $globalTerm->academic_year_id,
            'parent_term_id' => $globalTerm->id,
            'name' => $globalTerm->name,
            'profile_id' => $this->profileId,
            'curriculum_id' => $this->curriculumId,
            'class' => $this->className,
            'class_size' => $this->classSize,
            'start_date' => $globalTerm->start_date,
            'end_date' => $globalTerm->end_date,
            'lesson_days' => array_values($this->lessonDays),
            'lesson_minutes' => $this->lessonMinutes,
            'scheme_source' => $this->schemeChoice === 'upload' ? 'uploaded' : 'generated',
            'scheme_status' => 'pending',
        ]);

        if ($this->schemeChoice === 'upload') {
            $path = $this->schemeDocument->store('schemes', 'local');
            $term->update([
                'scheme_file_path' => $path,
                'scheme_original_filename' => $this->schemeDocument->getClientOriginalName(),
                'scheme_uploaded_at' => now(),
            ]);
            ImportUploadedScheme::dispatch($term->id);
            $this->statusMessage = 'Weekly scheme uploaded. Reading and saving the weeks is in progress.';
        } else {
            GenerateWeeklyScheme::dispatch($term->id);
            $this->statusMessage = 'Generating your weekly scheme from the published curriculum and term dates.';
        }

        $this->createdTermId = $term->id;
        $this->saved = true;

        return null;
    }

    public function render(): View
    {
        $profiles = auth()->user()->profiles()->orderBy('school')->get();
        $published = Curriculum::query()
            ->where('status', 'available')
            ->orderBy('level_group')
            ->orderBy('class')
            ->orderBy('subject')
            ->get();
        $levels = $published->pluck('level_group')->unique()->sort()->values();
        $classes = $published->where('level_group', $this->level)->pluck('class')->unique()->sort()->values();
        $subjects = $published
            ->where('level_group', $this->level)
            ->where('class', $this->className)
            ->pluck('subject')
            ->unique()
            ->sort()
            ->values();

        $activeYear = AcademicYear::query()->where('is_active', true)->first();
        $globalTerms = Term::query()
            ->whereNull('user_id')
            ->when($activeYear, fn ($query) => $query->where('academic_year_id', $activeYear->id))
            ->with('academicYear')
            ->orderBy('start_date')
            ->get();

        return view('livewire.planning.setup', compact(
            'profiles', 'levels', 'classes', 'subjects', 'activeYear', 'globalTerms'
        ));
    }
}
