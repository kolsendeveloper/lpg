<?php

namespace App\Services\Generation;

use App\Models\Week;
use RuntimeException;

class GeminiLessonPlanGenerator implements LessonPlanGenerator
{
    public function __construct(private GeminiClient $client) {}

    public function generate(Week $week): array
    {
        $week->loadMissing(['term.user', 'term.profile', 'curriculumItems']);
        $term = $week->term;
        if (! $term) {
            throw new RuntimeException('The lesson plan week is missing its term.');
        }

        $days = array_values(array_filter(
            is_array($term->lesson_days) ? $term->lesson_days : [],
            fn ($day): bool => is_string($day) && trim($day) !== ''
        ));
        if ($days === []) {
            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
        }
        $minutesByDay = is_array($term->lesson_minutes) ? $term->lesson_minutes : [];
        $profile = $term->profile;

        $itemLines = [];
        foreach ($week->curriculumItems as $item) {
            $itemLines[] = sprintf('%s (%s): %s', $item->code, $item->type ?? 'curriculum item', $item->description);
        }

        $profileLines = [];
        if ($profile) {
            $profileLines[] = 'School: '.($profile->school ?: 'not specified');
            $profileLines[] = 'Community: '.trim((string) ($profile->community_type ?: '').' '.($profile->local_context ?: ''));
            $profileLines[] = 'Available resources: '.$this->formatResources($profile->resources);
            $profileLines[] = 'Special needs: '.implode('; ', is_array($profile->special_needs) ? $profile->special_needs : []);
        }

        $prompt = implode("\n", array_merge([
            'Generate detailed, classroom-ready lesson plans for the given week.',
            'Use only the approved curriculum items listed below. Never invent, change or add curriculum codes or descriptions.',
            'Return one lesson per listed teaching day, using the exact day name and duration.',
            'Include measurable objectives, starter, main activity, plenary, support, challenge, assessment and homework.',
            'Adapt activities to the class size, available resources, community context and special needs.',
            'Return only valid JSON with shape: {"lessons":[{"day":string,"minutes":integer,"objectives":[string],"starter":string,"main":string,"plenary":string,"support":string,"challenge":string,"assessment":string,"homework":string}]}',
            'Class: '.($term->class ?: 'not specified').'; Class size: '.($term->class_size ?: 'not specified'),
            'Teaching days and minutes: '.implode(', ', array_map(
                fn (string $day): string => $day.'='.(int) ($minutesByDay[$day] ?? 40).'min',
                $days
            )),
            'Week number: '.$week->number,
            'Week topic: '.($week->topic ?: 'not specified'),
            'Week keywords: '.implode(', ', $week->keywords ?? []),
            'Week resources: '.implode(', ', $week->resources ?? []),
            'Week summary: '.($week->summary ?: 'not specified'),
            'Week teacher note: '.($week->teacher_note ?: 'not specified'),
            'Approved curriculum items for this week:',
            $itemLines === [] ? '(none — revision or consolidation week)' : implode("\n", $itemLines),
            'Teacher profile:',
        ], $profileLines === [] ? ['(not provided)'] : $profileLines));

        $result = $this->client->generateJson($prompt);
        $usage = [
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'cost_cents' => $result['cost_cents'],
            'model' => $result['model'],
        ];

        $rawLessons = $result['data']['lessons'] ?? null;
        if (! is_array($rawLessons) || $rawLessons === []) {
            throw new RuntimeException('Gemini did not return any lesson plans for this week.');
        }

        $allowedDays = array_map('strtolower', $days);
        $lessons = [];
        $seenDays = [];

        foreach ($rawLessons as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $day = is_string($entry['day'] ?? null) ? trim($entry['day']) : '';
            $dayKey = strtolower($day);
            if (! in_array($dayKey, $allowedDays, true) || isset($seenDays[$dayKey])) {
                continue;
            }
            $seenDays[$dayKey] = true;

            $canonicalDay = $days[array_search($dayKey, $allowedDays, true)];
            $minutes = filter_var($entry['minutes'] ?? null, FILTER_VALIDATE_INT);
            $configuredMinutes = (int) ($minutesByDay[$canonicalDay] ?? 40);

            $objectives = [];
            if (is_array($entry['objectives'] ?? null)) {
                foreach ($entry['objectives'] as $objective) {
                    if (is_string($objective) && trim($objective) !== '') {
                        $objectives[] = mb_substr(trim($objective), 0, 500);
                        if (count($objectives) >= 8) {
                            break;
                        }
                    }
                }
            }

            $lessons[] = [
                'day' => $canonicalDay,
                'minutes' => $minutes === false ? $configuredMinutes : min(600, max(1, $minutes)),
                'objectives' => $objectives,
                'starter' => $this->nullableString($entry['starter'] ?? null, 2000),
                'main' => $this->nullableString($entry['main'] ?? null, 4000),
                'plenary' => $this->nullableString($entry['plenary'] ?? null, 2000),
                'support' => $this->nullableString($entry['support'] ?? null, 2000),
                'challenge' => $this->nullableString($entry['challenge'] ?? null, 2000),
                'assessment' => $this->nullableString($entry['assessment'] ?? null, 2000),
                'homework' => $this->nullableString($entry['homework'] ?? null, 2000),
            ];
        }

        if ($lessons === []) {
            throw new RuntimeException('Gemini returned lessons for days outside this term timetable.');
        }

        return ['lessons' => $lessons, 'usage' => $usage];
    }

    /**
     * @param  mixed  $resources
     */
    private function formatResources(mixed $resources): string
    {
        if (! is_array($resources)) {
            return 'not specified';
        }

        $parts = [];
        foreach ($resources as $resource) {
            if (is_array($resource)) {
                $parts[] = trim((string) ($resource['name'] ?? '').' ('.(int) ($resource['quantity'] ?? 1).')');
            }
        }

        return $parts === [] ? 'not specified' : implode('; ', $parts);
    }

    private function nullableString(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }
}
