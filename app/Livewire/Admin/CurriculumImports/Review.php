<?php

namespace App\Livewire\Admin\CurriculumImports;

use App\Models\CurriculumImport;
use App\Models\CurriculumImportRow;
use App\Services\Curriculum\CurriculumValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app')]
class Review extends Component
{
    use WithPagination;

    public int $importId;

    public ?int $selectedRowId = null;

    public ?int $selectedPageNumber = null;

    public ?string $strand = null;

    public ?string $subStrand = null;

    public ?string $type = null;

    public ?string $parentCode = null;

    public ?string $code = null;

    public ?string $description = null;

    public ?int $sourcePage = null;

    public function mount(int $importId): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
        $this->importId = $importId;

        $row = $this->import()->rows()->orderBy('id')->first();
        if ($row) {
            $this->loadRow($row->id);

            return;
        }

        $this->selectedPageNumber = $this->import()->pages()->orderBy('page_number')->value('page_number');
    }

    public function loadRow(int $rowId): void
    {
        $row = $this->import()->rows()->whereKey($rowId)->firstOrFail();
        $this->selectedRowId = $row->id;
        $this->selectedPageNumber = $row->source_page
            ?? $this->import()->pages()->orderBy('page_number')->value('page_number');
        $this->strand = $row->strand;
        $this->subStrand = $row->sub_strand;
        $this->type = $row->type;
        $this->parentCode = $row->parent_code;
        $this->code = $row->code;
        $this->description = $row->description;
        $this->sourcePage = $row->source_page;
    }

    public function selectPage(int $pageNumber): void
    {
        abort_unless($this->import()->pages()->where('page_number', $pageNumber)->exists(), 404);
        $this->selectedPageNumber = $pageNumber;
    }

    public function previousPageImage(): void
    {
        if ($this->selectedPageNumber === null) {
            return;
        }

        $previousPage = $this->import()->pages()
            ->where('page_number', '<', $this->selectedPageNumber)
            ->max('page_number');

        if ($previousPage !== null) {
            $this->selectedPageNumber = (int) $previousPage;
        }
    }

    public function nextPageImage(): void
    {
        if ($this->selectedPageNumber === null) {
            return;
        }

        $nextPage = $this->import()->pages()
            ->where('page_number', '>', $this->selectedPageNumber)
            ->min('page_number');

        if ($nextPage !== null) {
            $this->selectedPageNumber = (int) $nextPage;
        }
    }

    public function saveRow(CurriculumValidator $validator): void
    {
        $this->ensureReviewable();
        $validated = $this->validate([
            'strand' => ['nullable', 'string', 'max:255'],
            'subStrand' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'parentCode' => ['nullable', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'sourcePage' => ['nullable', 'integer', 'min:1', 'max:'.config('documents.maximum_pdf_pages')],
        ]);

        $row = $this->selectedRow();
        $row->update([
            'strand' => $validated['strand'],
            'sub_strand' => $validated['subStrand'],
            'type' => $validated['type'],
            'parent_code' => $validated['parentCode'],
            'code' => $validated['code'],
            'description' => $validated['description'],
            'source_page' => $validated['sourcePage'],
            'status' => 'pending',
        ]);

        $validator->validate($this->import()->fresh());
        $this->loadRow($row->id);
    }

    public function approveRow(): void
    {
        $this->ensureReviewable();
        $row = $this->selectedRow();
        if (filled($row->problems)) {
            $this->addError('selectedRowId', 'Resolve the automatic checks or reject this row before approving it.');

            return;
        }

        $row->update(['status' => 'approved']);
    }

    public function rejectRow(): void
    {
        $this->ensureReviewable();
        $this->selectedRow()->update(['status' => 'rejected']);
    }

    public function publish(CurriculumValidator $validator): void
    {
        $this->ensureReviewable();

        $this->resetErrorBag('publish');
        $error = DB::transaction(function () use ($validator): ?string {
            $import = CurriculumImport::whereKey($this->importId)->lockForUpdate()->firstOrFail();
            $validator->validate($import);
            $import->refresh();

            if ($import->status !== 'review') {
                return 'This import is not ready for review.';
            }
            if ($import->rows()->where('status', 'pending')->exists()) {
                return 'Review every extracted row by approving or rejecting it before publishing.';
            }

            $approvedRows = $import->rows()->where('status', 'approved')->get();
            if ($approvedRows->isEmpty()) {
                return 'Approve at least one valid row before publishing.';
            }
            if ($approvedRows->contains(fn (CurriculumImportRow $row) => filled($row->problems))) {
                return 'Approved rows must pass automatic checks before publishing.';
            }

            $curriculum = $import->curriculum()->lockForUpdate()->firstOrFail();
            if ($curriculum->status === 'available') {
                return 'This curriculum version is already published.';
            }

            foreach ($approvedRows as $row) {
                $curriculum->items()->create([
                    'strand' => $row->strand,
                    'sub_strand' => $row->sub_strand,
                    'type' => $row->type,
                    'parent_code' => $row->parent_code,
                    'code' => $row->code,
                    'description' => $row->description,
                    'source_page' => $row->source_page,
                ]);
            }

            $curriculum->update(['status' => 'available']);
            $import->update([
                'status' => 'published',
                'notes' => 'Published by the superadmin after row review.',
            ]);

            return null;
        });

        if ($error !== null) {
            $this->addError('publish', $error);
        }
    }

    private function import(): CurriculumImport
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);

        return CurriculumImport::with('curriculum')->findOrFail($this->importId);
    }

    private function selectedRow(): CurriculumImportRow
    {
        if (! $this->selectedRowId) {
            abort(404);
        }

        return $this->import()->rows()->whereKey($this->selectedRowId)->firstOrFail();
    }

    private function ensureReviewable(): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
        abort_if($this->import()->status === 'published', 422, 'Published curriculum imports are read-only.');
    }

    public function render(): View
    {
        $import = $this->import();
        $rows = $import->rows()->orderBy('source_page')->orderBy('id')->paginate(20);
        $selectedRow = $this->selectedRowId
            ? $import->rows()->whereKey($this->selectedRowId)->first()
            : null;
        $selectedPage = $this->selectedPageNumber
            ? $import->pages()->where('page_number', $this->selectedPageNumber)->first()
            : null;
        $previousPageNumber = $this->selectedPageNumber
            ? $import->pages()->where('page_number', '<', $this->selectedPageNumber)->max('page_number')
            : null;
        $nextPageNumber = $this->selectedPageNumber
            ? $import->pages()->where('page_number', '>', $this->selectedPageNumber)->min('page_number')
            : null;

        return view('livewire.admin.curriculum-imports.review', compact(
            'import',
            'rows',
            'selectedRow',
            'selectedPage',
            'previousPageNumber',
            'nextPageNumber'
        ));
    }
}
