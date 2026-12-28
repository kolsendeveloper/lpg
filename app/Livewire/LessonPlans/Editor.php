<?php

namespace App\Livewire\LessonPlans;

use App\Jobs\GenerateLessonPlan;
use App\Models\Lesson;
use App\Models\Term;
use App\Models\Week;
use App\Services\Generation\GenerationGuard;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use RuntimeException;

#[Layout('components.layouts.app')]
class Editor extends Component
{
    public ?int $termId = null;

    public ?int $weekId = null;

    public array $lessons = [];

    public bool $saved = false;

    public string $notice = '';

    public string $errorNotice = '';

    public function mount(): void
    {
        $term = auth()->user()->terms()
            ->whereHas('weeks')
            ->latest('id')
            ->first();

        if ($term) {
            $this->termId = $term->id;
            $week = $term->weeks()->whereHas('lessons')->orderBy('number')->first()
                ?? $term->weeks()->orderBy('number')->first();
            if ($week) {
                $this->weekId = $week->id;
                $this->loadLessons();
            }
        }
    }

    public function updatedTermId(): void
    {
        $this->weekId = null;
        $this->lessons = [];
        $this->saved = false;
        $this->notice = '';
        $this->errorNotice = '';

        $week = $this->ownedTerm()?->weeks()->orderBy('number')->first();
        if ($week) {
            $this->weekId = $week->id;
            $this->loadLessons();
        }
    }

    public function updatedWeekId(): void
    {
        $this->lessons = [];
        $this->saved = false;
        $this->notice = '';
        $this->errorNotice = '';
        $this->loadLessons();
    }

    public function ownedTerm(): ?Term
    {
        return $this->termId
            ? auth()->user()->terms()->whereKey($this->termId)->first()
            : null;
    }

    public function selectedWeek(): ?Week
    {
        return $this->weekId
            ? $this->ownedTerm()?->weeks()->whereKey($this->weekId)->first()
            : null;
    }

    public function loadLessons(): void
    {
        $week = $this->selectedWeek();
        $this->lessons = $week
            ? $week->lessons()->orderBy('id')->get()->map(fn (Lesson $lesson): array => [
                'id' => $lesson->id,
                'day' => $lesson->day,
                'minutes' => $lesson->minutes,
                'objectives' => implode("\n", $lesson->objectives ?? []),
                'starter' => $lesson->starter ?? '',
                'main' => $lesson->main ?? '',
                'plenary' => $lesson->plenary ?? '',
                'support' => $lesson->support ?? '',
                'challenge' => $lesson->challenge ?? '',
                'assessment' => $lesson->assessment ?? '',
                'homework' => $lesson->homework ?? '',
            ])->all()
            : [];
    }

    public function generate(): void
    {
        $week = $this->selectedWeek();
        if (! $week) {
            $this->addError('weekId', 'Choose a saved week.');

            return;
        }

        $this->notice = '';
        $this->errorNotice = '';

        try {
            app(GenerationGuard::class)->assertAllowed(auth()->user());
        } catch (RuntimeException $exception) {
            $this->errorNotice = $exception->getMessage();

            return;
        }

        if ($week->lessons()->where('is_ai_generated', true)->exists()) {
            $this->errorNotice = 'This week already has generated lesson plans. You can edit them below.';

            return;
        }

        GenerateLessonPlan::dispatch($week->id);
        $this->notice = "Generating lesson plans for week {$week->number}. Refresh in a moment to edit or export them.";
    }

    public function save(): void
    {
        $this->saved = false;
        $week = $this->selectedWeek();
        if (! $week) {
            $this->addError('weekId', 'Choose a saved week.');

            return;
        }

        $this->validate([
            'lessons' => ['required', 'array', 'min:1'],
            'lessons.*.id' => ['required', 'integer'],
            'lessons.*.minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'lessons.*.objectives' => ['nullable', 'string'],
            'lessons.*.starter' => ['nullable', 'string'],
            'lessons.*.main' => ['nullable', 'string'],
            'lessons.*.plenary' => ['nullable', 'string'],
            'lessons.*.support' => ['nullable', 'string'],
            'lessons.*.challenge' => ['nullable', 'string'],
            'lessons.*.assessment' => ['nullable', 'string'],
            'lessons.*.homework' => ['nullable', 'string'],
        ]);

        foreach ($this->lessons as $entry) {
            $lesson = $week->lessons()->whereKey((int) $entry['id'])->first();
            if (! $lesson) {
                abort(403);
            }

            $lesson->update([
                'minutes' => (int) $entry['minutes'],
                'objectives' => $this->linesFromText((string) ($entry['objectives'] ?? '')),
                'starter' => $entry['starter'] ?: null,
                'main' => $entry['main'] ?: null,
                'plenary' => $entry['plenary'] ?: null,
                'support' => $entry['support'] ?: null,
                'challenge' => $entry['challenge'] ?: null,
                'assessment' => $entry['assessment'] ?: null,
                'homework' => $entry['homework'] ?: null,
            ]);
        }

        $this->saved = true;
        $this->loadLessons();
    }

    /**
     * @return list<string>
     */
    private function linesFromText(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R/', $text) ?: []),
            fn (string $line): bool => $line !== ''
        ));
    }

    public function render(): View
    {
        $terms = auth()->user()->terms()
            ->with(['parentTerm', 'curriculum', 'profile'])
            ->whereHas('weeks')
            ->latest('id')
            ->get();
        $term = $this->ownedTerm();
        $weeks = $term?->weeks()->orderBy('number')->get() ?? collect();
        $week = $this->selectedWeek();

        return view('livewire.lesson-plans.editor', compact('terms', 'term', 'weeks', 'week'));
    }
}
