<?php

namespace App\Jobs;

use App\Models\CurriculumImport;
use App\Models\CurriculumImportPage;
use App\Services\Documents\DocumentReaderContract;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrepareCurriculumImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 30];

    public int $timeout = 120;

    public function __construct(public int $importId) {}

    public function handle(DocumentReaderContract $reader): void
    {
        $import = CurriculumImport::with('curriculum')->findOrFail($this->importId);
        $pageCount = $reader->pdfPageCount(Storage::disk('local')->path($import->file_path));
        $pageEnd = $import->page_end ?? $pageCount;

        if ($import->page_start < 1 || $pageEnd < $import->page_start || $pageEnd > $pageCount) {
            $import->update([
                'status' => 'failed',
                'error_message' => "Selected pages {$import->page_start}-{$pageEnd} are outside this PDF, which has {$pageCount} pages.",
            ]);

            return;
        }

        $selectedPageCount = $pageEnd - $import->page_start + 1;
        $chunkSize = (int) config('documents.pages_per_chunk', 15);
        $totalChunks = (int) ceil($selectedPageCount / $chunkSize);

        $import->update([
            'page_end' => $pageEnd,
            'page_count' => $selectedPageCount,
            'processed_pages' => 0,
            'total_chunks' => $totalChunks,
            'completed_chunks' => 0,
            'status' => 'processing',
            'error_message' => null,
        ]);

        for ($start = $import->page_start; $start <= $pageEnd; $start += $chunkSize) {
            $end = min($start + $chunkSize - 1, $pageEnd);
            for ($page = $start; $page <= $end; $page++) {
                CurriculumImportPage::firstOrCreate([
                    'import_id' => $import->id,
                    'page_number' => $page,
                ]);
            }

            ExtractCurriculumChunk::dispatch(
                $import->id,
                $start,
                $end,
                max($import->page_start, $start - 1),
                min($pageEnd, $end + 1)
            );
        }

        if ($totalChunks === 0) {
            throw new RuntimeException('The selected page range contains no pages.');
        }
    }

    public function failed(?Throwable $exception): void
    {
        CurriculumImport::whereKey($this->importId)->update([
            'status' => 'failed',
            'error_message' => $exception?->getMessage() ?? 'The import could not be prepared.',
        ]);
    }
}
