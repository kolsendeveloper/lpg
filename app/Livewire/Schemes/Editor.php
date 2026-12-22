<?php

namespace App\Livewire\Schemes;

use App\Models\Term;
use App\Models\Week;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Editor extends Component
{
    public ?int $termId = null;

    public ?int $weekId = null;

    public int $weekNumber = 1;

    public string $weekEnding = '';

    public string $topic = '';

    public string $keywordsText = '';

    public string $resourcesText = '';

    public string $summary = '';

    public string $teacherNote = '';

    public array $selectedItemIds = [];

    public bool $saved = false;

    public function mount(): void
    {
        $term = auth()->user()->terms()->latest('id')->first();
        if ($term) {
            $this->termId = $term->id;
            $this->beginNewWeek();
        }
    }

    public function updatedTermId(): void
    {
        $this->weekId = null;
        $this->beginNewWeek();
    }

    public function beginNewWeek(): void
    {
        $this->saved = false;
        $this->weekId = null;
        $this->weekNumber = $this->ownedTerm()?->weeks()->count() + 1;
        $this->weekEnding = '';
        $this->topic = '';
        $this->keywordsText = '';
        $this->resourcesText = '';
        $this->summary = '';
        $this->teacherNote = '';
        $this->selectedItemIds = [];
    }

    public function loadWeek(int $weekId): void
    {
        $week = $this->ownedTerm()?->weeks()->whereKey($weekId)->first();
        if (! $week) {
            abort(403);
        }

        $this->saved = false;
        $this->weekId = $week->id;
        $this->weekNumber = $week->number;
        $this->weekEnding = $week->week_ending?->toDateString() ?? '';
        $this->topic = $week->topic ?? '';
        $this->keywordsText = implode("\n", $week->keywords ?? []);
        $this->resourcesText = implode("\n", $week->resources ?? []);
        $this->summary = $week->summary ?? '';
        $this->teacherNote = $week->teacher_note ?? '';
        $this->selectedItemIds = $week->curriculumItems()->pluck('curriculum_items.id')->map(fn ($id) => (int) $id)->all();
    }

    public function ownedTerm(): ?Term
    {
        if (! $this->termId) {
            return null;
        }

        return auth()->user()->terms()->whereKey($this->termId)->first();
    }

    public function save(): mixed
    {
        $this->saved = false;
        $term = $this->ownedTerm();

        if (! $term) {
            $this->addError('termId', 'Choose a term you own.');

            return null;
        }

        $this->validate([
            'weekNumber' => ['required', 'integer', 'min:1', 'max:52'],
            'weekEnding' => ['nullable', 'date'],
            'topic' => ['nullable', 'string', 'max:255'],
            'keywordsText' => ['nullable', 'string'],
            'resourcesText' => ['nullable', 'string'],
            'summary' => ['nullable', 'string'],
            'teacherNote' => ['nullable', 'string'],
            'selectedItemIds' => ['array'],
            'selectedItemIds.*' => ['integer'],
        ]);

        $existing = $term->weeks()->where('number', $this->weekNumber);
        if ($this->weekId) {
            $existing->whereKeyNot($this->weekId);
        }
        if ($existing->exists()) {
            $this->addError('weekNumber', 'A week with this number already exists.');

            return null;
        }

        $keywords = $this->linesFromText($this->keywordsText);
        $resources = $this->linesFromText($this->resourcesText);

        $week = $this->weekId
            ? $term->weeks()->whereKey($this->weekId)->firstOrFail()
            : new Week(['term_id' => $term->id]);

        $week->fill([
            'term_id' => $term->id,
            'number' => $this->weekNumber,
            'week_ending' => $this->weekEnding ?: null,
            'topic' => $this->topic ?: null,
            'keywords' => $keywords,
            'resources' => $resources,
            'summary' => $this->summary ?: null,
            'teacher_note' => $this->teacherNote ?: null,
        ]);
        $week->save();

        $allowedItemIds = $term->curriculum->items()->pluck('id')->all();
        $selectedItemIds = array_values(array_intersect(
            array_map('intval', $this->selectedItemIds),
            $allowedItemIds
        ));
        $week->curriculumItems()->sync($selectedItemIds);

        $this->weekId = $week->id;
        $this->saved = true;

        return null;
    }

    private function linesFromText(string $text): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\R/', $text) ?: []),
            fn (string $line) => $line !== ''
        ));
    }

    public function render(): View
    {
        $terms = auth()->user()->terms()
            ->with(['curriculum', 'profile'])
            ->latest('id')
            ->get();
        $term = $this->ownedTerm();
        $weeks = $term?->weeks()->orderBy('number')->get() ?? collect();
        $curriculumItems = $term
            ? $term->curriculum->items()->orderBy('code')->get()
            : collect();

        return view('livewire.schemes.editor', compact('terms', 'term', 'weeks', 'curriculumItems'));
    }
}
