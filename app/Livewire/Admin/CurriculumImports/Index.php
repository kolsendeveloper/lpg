<?php

namespace App\Livewire\Admin\CurriculumImports;

use App\Jobs\PrepareCurriculumImport;
use App\Models\Curriculum;
use App\Models\CurriculumImport;
use App\Services\Documents\DocumentReaderContract;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use WithFileUploads;
    use WithPagination;

    public $file = null;

    public string $levelGroup = '';

    public string $className = '';

    public string $subject = '';

    public string $version = '';

    public int $pageStart = 1;

    public ?int $pageEnd = null;

    public ?string $message = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isSuperadmin(), 403);
    }

    public function upload(DocumentReaderContract $reader): void
    {
        $this->message = null;
        $this->validate([
            'file' => ['required', 'file', 'mimetypes:application/pdf', 'max:'.config('documents.max_upload_kilobytes')],
            'levelGroup' => ['required', 'string', 'max:100'],
            'className' => ['required', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:150'],
            'version' => ['required', 'string', 'max:100'],
            'pageStart' => ['required', 'integer', 'min:1', 'max:'.config('documents.maximum_pdf_pages')],
            'pageEnd' => ['nullable', 'integer', 'gte:pageStart', 'max:'.config('documents.maximum_pdf_pages')],
        ]);

        try {
            $format = $reader->detectFormat($this->file->getRealPath());
        } catch (RuntimeException $exception) {
            $this->addError('file', $exception->getMessage());

            return;
        }

        if ($format !== 'pdf') {
            $this->addError('file', 'The uploaded file content is not a PDF.');

            return;
        }

        $existingCurriculum = Curriculum::query()
            ->where('level_group', $this->levelGroup)
            ->where('class', $this->className)
            ->where('subject', $this->subject)
            ->where('version', $this->version)
            ->first();

        if ($existingCurriculum?->status === 'available') {
            $this->addError('version', 'This curriculum version is already published and cannot be replaced.');

            return;
        }

        $storedPath = $this->file->storeAs(
            'curriculum-imports',
            Str::uuid().'.pdf',
            'local'
        );
        if (! is_string($storedPath)) {
            throw new RuntimeException('The uploaded PDF could not be stored in private storage.');
        }

        $curriculum = $existingCurriculum ?? Curriculum::create([
            'level_group' => $this->levelGroup,
            'class' => $this->className,
            'subject' => $this->subject,
            'version' => $this->version,
            'status' => 'draft',
        ]);

        $import = CurriculumImport::create([
            'curriculum_id' => $curriculum->id,
            'user_id' => auth()->id(),
            'file_path' => $storedPath,
            'original_filename' => $this->file->getClientOriginalName(),
            'status' => 'queued',
            'page_start' => $this->pageStart,
            'page_end' => $this->pageEnd,
        ]);

        PrepareCurriculumImport::dispatch($import->id);

        $this->resetPage();
        $this->reset(['file', 'levelGroup', 'className', 'subject', 'version', 'pageStart', 'pageEnd']);
        $this->pageStart = 1;
        $this->message = 'Upload saved. Page counting and extraction are queued; this curriculum stays a draft until you review and publish it for all users.';
    }

    public function render(): View
    {
        $imports = CurriculumImport::with('curriculum')
            ->latest('id')
            ->paginate(20);

        return view('livewire.admin.curriculum-imports.index', compact('imports'));
    }
}
