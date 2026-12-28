<?php

namespace App\Jobs;

use App\Models\CurriculumImport;
use App\Services\Curriculum\CurriculumExtractor;
use App\Services\Documents\DocumentReaderContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ExtractCurriculumChunk implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public int $timeout = 180;

    public function __construct(
        public int $importId,
        public int $startPage,
        public int $endPage,
        public int $contextStartPage,
        public int $contextEndPage
    ) {}

    public function handle(DocumentReaderContract $reader, CurriculumExtractor $extractor): void
    {
        $import = CurriculumImport::with('curriculum')->findOrFail($this->importId);

        if (in_array($import->status, ['review', 'published', 'failed'], true)) {
            return;
        }

        $chunkPages = $import->pages()
            ->whereBetween('page_number', [$this->startPage, $this->endPage]);
        $expectedPageCount = $this->endPage - $this->startPage + 1;
        if ($chunkPages->count() !== $expectedPageCount) {
            throw new RuntimeException('The selected source pages have not been prepared for extraction.');
        }

        if (! $chunkPages->whereNull('processed_at')->exists()) {
            if ($import->status === 'validating'
                && $import->total_chunks > 0
                && $import->completed_chunks >= $import->total_chunks) {
                ValidateCurriculumImport::dispatch($import->id);
            }

            return;
        }

        $absolutePath = Storage::disk('local')->path($import->file_path);
        $pages = [];

        for ($pageNumber = $this->contextStartPage; $pageNumber <= $this->contextEndPage; $pageNumber++) {
            $page = $reader->readPdfPage($absolutePath, $pageNumber);
            $pages[] = [
                ...$page,
                'extract' => $pageNumber >= $this->startPage && $pageNumber <= $this->endPage,
            ];
        }

        $rows = $extractor->extract($import->curriculum, $pages);
        $ownedRows = array_values(array_filter($rows, function (array $row): bool {
            $sourcePage = filter_var($row['source_page'] ?? null, FILTER_VALIDATE_INT);

            return $sourcePage === false
                || $sourcePage === null
                || ($sourcePage >= $this->startPage && $sourcePage <= $this->endPage);
        }));

        $ownedPages = array_values(array_filter($pages, fn (array $page): bool => $page['extract']));
        foreach ($ownedPages as $page) {
            $imagePath = "curriculum-imports/{$import->id}/pages/{$page['page_number']}.png";
            $image = base64_decode($page['image_base64'], true);
            if ($image === false || ! Storage::disk('local')->put($imagePath, $image)) {
                throw new RuntimeException("Could not save the source image for page {$page['page_number']}.");
            }
        }

        $shouldValidate = false;
        DB::transaction(function () use ($import, $ownedPages, $ownedRows, &$shouldValidate): void {
            $lockedImport = CurriculumImport::whereKey($import->id)->lockForUpdate()->firstOrFail();
            $pendingPages = $lockedImport->pages()
                ->whereBetween('page_number', [$this->startPage, $this->endPage])
                ->whereNull('processed_at')
                ->get();

            if ($pendingPages->isEmpty()) {
                $shouldValidate = $lockedImport->status === 'validating'
                    && $lockedImport->total_chunks > 0
                    && $lockedImport->completed_chunks >= $lockedImport->total_chunks;

                return;
            }

            foreach ($pendingPages as $pageModel) {
                $sourcePage = collect($ownedPages)->firstWhere('page_number', $pageModel->page_number);
                if (! $sourcePage) {
                    throw new RuntimeException("The extracted data for page {$pageModel->page_number} is missing.");
                }

                $pageModel->update([
                    'extracted_text' => $sourcePage['text'],
                    'image_path' => "curriculum-imports/{$lockedImport->id}/pages/{$pageModel->page_number}.png",
                    'status' => 'processed',
                    'processed_at' => now(),
                ]);
            }

            foreach ($ownedRows as $row) {
                $sourcePage = filter_var($row['source_page'] ?? null, FILTER_VALIDATE_INT);
                $lockedImport->rows()->create([
                    'strand' => $this->nullableString($row['strand'] ?? null),
                    'sub_strand' => $this->nullableString($row['sub_strand'] ?? null),
                    'type' => $this->nullableString($row['type'] ?? null),
                    'parent_code' => $this->nullableString($row['parent_code'] ?? null),
                    'code' => $this->nullableString($row['code'] ?? null),
                    'description' => $this->nullableString($row['description'] ?? null),
                    'source_page' => $sourcePage === false || $sourcePage === null ? null : $sourcePage,
                    'status' => 'pending',
                ]);
            }

            $processedPages = $lockedImport->processed_pages + $pendingPages->count();
            $completedChunks = $lockedImport->completed_chunks + 1;
            $shouldValidate = $completedChunks >= $lockedImport->total_chunks;

            $lockedImport->update([
                'processed_pages' => $processedPages,
                'completed_chunks' => $completedChunks,
                'status' => $shouldValidate ? 'validating' : 'processing',
            ]);
        });

        if ($shouldValidate) {
            ValidateCurriculumImport::dispatch($import->id);
        }
    }

    public function failed(?Throwable $exception): void
    {
        CurriculumImport::whereKey($this->importId)->update([
            'status' => 'failed',
            'error_message' => $exception?->getMessage() ?? 'A curriculum extraction chunk failed.',
        ]);
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || ! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
