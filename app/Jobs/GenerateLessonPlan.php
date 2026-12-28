<?php

namespace App\Jobs;

use App\Models\Lesson;
use App\Models\Week;
use App\Services\AuditLogService;
use App\Services\Generation\GenerationGuard;
use App\Services\Generation\GenerationLogger;
use App\Services\Generation\LessonPlanGenerator;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class GenerateLessonPlan implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public int $weekId) {}

    public function uniqueId(): string
    {
        return 'lesson-plan-'.$this->weekId;
    }

    public function handle(
        LessonPlanGenerator $generator,
        GenerationGuard $guard,
        GenerationLogger $logger,
        AuditLogService $audit
    ): void {
        $week = Week::with(['term.user', 'curriculumItems'])->findOrFail($this->weekId);
        $user = $week->term?->user;
        if (! $user) {
            throw new RuntimeException('The planning term has no owner.');
        }

        $guard->assertAllowed($user);

        $result = $generator->generate($week);
        $usage = $result['usage'];

        DB::transaction(function () use ($week, $result): void {
            $lockedWeek = Week::whereKey($week->id)->lockForUpdate()->firstOrFail();
            if ($lockedWeek->lessons()->where('is_ai_generated', true)->exists()) {
                throw new RuntimeException('This week already has generated lesson plans. Clear them before generating again.');
            }

            foreach ($result['lessons'] as $lesson) {
                Lesson::create([
                    'week_id' => $lockedWeek->id,
                    'day' => $lesson['day'],
                    'minutes' => $lesson['minutes'],
                    'objectives' => $lesson['objectives'],
                    'starter' => $lesson['starter'],
                    'main' => $lesson['main'],
                    'plenary' => $lesson['plenary'],
                    'support' => $lesson['support'],
                    'challenge' => $lesson['challenge'],
                    'assessment' => $lesson['assessment'],
                    'homework' => $lesson['homework'],
                    'is_ai_generated' => true,
                ]);
            }

            $lockedWeek->term?->update(['scheme_status' => 'ready']);
        });

        $logger->success($user, 'lesson_plan', $usage, $week);
        $audit->record('lesson_plan.generated', $week, ['lessons' => count($result['lessons'])]);
    }

    public function failed(?Throwable $exception): void
    {
        $week = Week::with('term.user')->find($this->weekId);
        if (! $week?->term?->user) {
            return;
        }

        $week->term->update([
            'scheme_status' => 'failed',
            'scheme_notes' => $exception?->getMessage() ?? 'Lesson plan generation failed.',
        ]);

        app(GenerationLogger::class)->failure($week->term->user, 'lesson_plan', null, $week);
    }
}
