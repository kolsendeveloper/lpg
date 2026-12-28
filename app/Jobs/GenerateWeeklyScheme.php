<?php

namespace App\Jobs;

use App\Models\Term;
use App\Models\Week;
use App\Services\AuditLogService;
use App\Services\Generation\GenerationGuard;
use App\Services\Generation\GenerationLogger;
use App\Services\Generation\SchemeAllocator;
use App\Services\Generation\SchemeTopicSuggester;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class GenerateWeeklyScheme implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public int $termId) {}

    public function uniqueId(): string
    {
        return 'weekly-scheme-'.$this->termId;
    }

    public function handle(
        SchemeAllocator $allocator,
        SchemeTopicSuggester $suggester,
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
            throw new RuntimeException('This term already has saved weeks. Clear them before generating a new scheme.');
        }

        $weeks = $allocator->allocate($term);
        $items = $term->curriculum?->items()
            ->get(['id', 'code', 'description', 'strand', 'sub_strand'])
            ->map(fn ($item): array => [
                'id' => (int) $item->id,
                'code' => (string) $item->code,
                'description' => $item->description,
                'strand' => $item->strand,
            ])
            ->all() ?? [];

        $assist = $suggester->suggest($term, $weeks, $items);
        $suggestions = $assist['suggestions'];
        $usage = $assist['usage'];

        DB::transaction(function () use ($term, $weeks, $suggestions, $items): void {
            $lockedTerm = Term::whereKey($term->id)->lockForUpdate()->firstOrFail();
            if ($lockedTerm->weeks()->exists()) {
                throw new RuntimeException('This term already has saved weeks.');
            }

            foreach ($weeks as $week) {
                $suggestion = $suggestions[$week['number']] ?? null;
                $model = Week::create([
                    'term_id' => $lockedTerm->id,
                    'number' => $week['number'],
                    'week_ending' => $week['week_ending'],
                    'topic' => $suggestion['topic'] ?? $week['topic'],
                    'keywords' => $suggestion['keywords'] ?? $week['keywords'],
                    'resources' => $week['resources'],
                    'summary' => $suggestion['summary'] ?? $week['summary'],
                    'lesson_count_estimate' => $suggestion['lesson_count_estimate'] ?? $week['lesson_count_estimate'],
                    'source' => 'generated',
                ]);
                $model->curriculumItems()->sync($week['item_ids']);
            }

            $lockedTerm->update([
                'scheme_status' => 'ready',
                'scheme_notes' => sprintf(
                    'Generated %d weeks from %d approved curriculum items. AI assist: %s.',
                    count($weeks),
                    count($items),
                    $suggestions !== [] ? 'topics and lesson estimates' : 'code-only fallback'
                ),
            ]);
        });

        $logger->success($user, 'scheme_generation', $usage, $term);
        $audit->record('scheme.generated', $term, ['weeks' => count($weeks)]);
    }

    public function failed(?Throwable $exception): void
    {
        $term = Term::with('user')->find($this->termId);
        if (! $term) {
            return;
        }

        $message = $exception?->getMessage() ?? 'Weekly scheme generation failed.';
        $term->update(['scheme_status' => 'failed', 'scheme_notes' => $message]);

        if ($term->user) {
            app(GenerationLogger::class)->failure($term->user, 'scheme_generation', null, $term);
        }
    }
}
