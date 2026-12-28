<?php

namespace App\Jobs;

use App\Models\CurriculumItem;
use App\Models\Term;
use App\Models\Week;
use App\Services\AuditLogService;
use App\Services\Documents\DocumentReaderContract;
use App\Services\Generation\GenerationGuard;
use App\Services\Generation\GenerationLogger;
use App\Services\Generation\SchemeDocumentParser;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ImportUploadedScheme implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $termId) {}

    public function uniqueId(): string
    {
        return 'uploaded-scheme-'.$this->termId;
    }

    public function handle(
        DocumentReaderContract $reader,
        SchemeDocumentParser $parser,
        GenerationGuard $guard,
        GenerationLogger $logger,
        AuditLogService $audit
    ): void {
        $term = Term::with(['user', 'curriculum', 'parentTerm'])->findOrFail($this->termId);
        $user = $term->user;
        if (! $user) {
            throw new RuntimeException('The planning term has no owner.');
        }

        $guard->assertAllowed($user);
        if ($term->weeks()->exists()) {
            throw new RuntimeException('This term already has saved weeks. Clear them before uploading another scheme.');
        }
        if (! filled($term->scheme_file_path)) {
            throw new RuntimeException('No weekly scheme document was uploaded for this term.');
        }

        $absolutePath = Storage::disk('local')->path($term->scheme_file_path);
        if (! is_file($absolutePath)) {
            throw new RuntimeException('The uploaded weekly scheme document could not be found.');
        }

        $pages = $reader->read($absolutePath);
        $parsed = $parser->parse($term, $pages);
        $usage = $parsed['usage'];

        $itemsByCode = CurriculumItem::query()
            ->where('curriculum_id', $term->curriculum_id)
            ->get()
            ->mapWithKeys(fn (CurriculumItem $item): array => [mb_strtoupper((string) $item->code) => (int) $item->id])
            ->all();

        DB::transaction(function () use ($term, $parsed, $itemsByCode): void {
            $lockedTerm = Term::whereKey($term->id)->lockForUpdate()->firstOrFail();
            if ($lockedTerm->weeks()->exists()) {
                throw new RuntimeException('This term already has saved weeks.');
            }

            foreach ($parsed['weeks'] as $week) {
                $model = Week::create([
                    'term_id' => $lockedTerm->id,
                    'number' => $week['number'],
                    'week_ending' => $week['week_ending'],
                    'topic' => $week['topic'],
                    'keywords' => $week['keywords'],
                    'resources' => $week['resources'],
                    'summary' => $week['summary'],
                    'lesson_count_estimate' => $week['lesson_count_estimate'],
                    'uploaded_row_number' => $week['number'],
                    'source' => 'uploaded',
                ]);

                $itemIds = [];
                foreach ($week['codes'] as $code) {
                    $itemId = $itemsByCode[mb_strtoupper($code)] ?? null;
                    if ($itemId !== null) {
                        $itemIds[] = $itemId;
                    }
                }
                $model->curriculumItems()->sync(array_values(array_unique($itemIds)));
            }

            $notes = sprintf('Imported %d weeks from %s.', count($parsed['weeks']), $lockedTerm->scheme_original_filename ?: 'uploaded document');
            if ($parsed['unknown_codes'] !== []) {
                $notes .= ' Unmatched codes were not saved: '.implode(', ', $parsed['unknown_codes']).'.';
            }

            $lockedTerm->update([
                'scheme_status' => 'ready',
                'scheme_notes' => $notes,
            ]);
        });

        $logger->success($user, 'scheme_import', $usage, $term);
        $audit->record('scheme.imported', $term, [
            'weeks' => count($parsed['weeks']),
            'unknown_codes' => $parsed['unknown_codes'],
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $term = Term::with('user')->find($this->termId);
        if (! $term) {
            return;
        }

        $term->update([
            'scheme_status' => 'failed',
            'scheme_notes' => $exception?->getMessage() ?? 'Weekly scheme import failed.',
        ]);

        if ($term->user) {
            app(GenerationLogger::class)->failure($term->user, 'scheme_import', null, $term);
        }
    }
}
