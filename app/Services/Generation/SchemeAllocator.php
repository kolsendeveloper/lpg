<?php

namespace App\Services\Generation;

use App\Models\CurriculumItem;
use App\Models\Term;
use Carbon\Carbon;
use RuntimeException;

/**
 * Decides curriculum order and week counts from the superadmin-defined term dates
 * and the published curriculum codes. Never invents curriculum items.
 */
class SchemeAllocator
{
    /**
     * @return list<array{number: int, week_ending: string, topic: string, keywords: list<string>, resources: list<string>, summary: ?string, lesson_count_estimate: int, item_ids: list<int>, is_revision: bool}>
     */
    public function allocate(Term $term): array
    {
        $curriculumId = $term->curriculum_id;
        if (! $curriculumId) {
            throw new RuntimeException('Choose a published curriculum before generating a weekly scheme.');
        }

        $start = ($term->parentTerm?->start_date ?? $term->start_date)?->copy()->startOfWeek();
        $end = $term->parentTerm?->end_date ?? $term->end_date;

        if (! $start || ! $end || $end->lessThan($start)) {
            throw new RuntimeException('The academic term dates are missing or invalid.');
        }

        $weeks = $this->calendarWeeks($start, $end);
        $items = $this->orderedItems($curriculumId);
        $lessonsPerWeek = max(1, count($term->lesson_days ?? []));

        $revisionWeeks = $this->revisionWeeks(count($weeks));
        $teachingWeekNumbers = array_values(array_filter(
            range(1, count($weeks)),
            fn (int $number): bool => ! in_array($number, $revisionWeeks, true)
        ));

        $allocated = [];
        foreach ($weeks as $weekNumber => $weekEnding) {
            $allocated[$weekNumber] = [
                'number' => $weekNumber,
                'week_ending' => $weekEnding,
                'topic' => null,
                'keywords' => [],
                'resources' => [],
                'summary' => null,
                'lesson_count_estimate' => $lessonsPerWeek,
                'item_ids' => [],
                'is_revision' => in_array($weekNumber, $revisionWeeks, true),
            ];
        }

        $itemCount = count($items);
        $teachingCount = max(1, count($teachingWeekNumbers));
        foreach ($items as $index => $item) {
            $teachingIndex = $itemCount > 0
                ? min($teachingCount - 1, (int) floor(($index * $teachingCount) / $itemCount))
                : 0;
            $weekNumber = $teachingWeekNumbers[$teachingIndex];
            $allocated[$weekNumber]['item_ids'][] = $item->id;
        }

        foreach ($allocated as $weekNumber => $week) {
            if ($week['is_revision']) {
                $week['topic'] = 'Revision and consolidation';
                $week['summary'] = 'Review covered curriculum indicators and prepare for assessment.';
            } elseif ($week['item_ids'] !== []) {
                $week['topic'] = $this->topicFromItems($items, $week['item_ids'], $weekNumber);
            } else {
                $week['topic'] = 'Consolidation and assessment';
                $week['summary'] = 'Consolidate prior learning and assess progress.';
            }

            if ($week['item_ids'] !== []) {
                $week['lesson_count_estimate'] = min(
                    $lessonsPerWeek,
                    max(1, count($week['item_ids']) * 2)
                );
            }

            $allocated[$weekNumber] = $week;
        }

        return array_values($allocated);
    }

    /**
     * @return array<int, string>
     */
    private function calendarWeeks(Carbon $start, Carbon $end): array
    {
        $weeks = [];
        $cursor = $start->copy();
        $number = 1;

        while ($cursor->lessThanOrEqualTo($end) && $number <= 52) {
            $weeks[$number] = $cursor->copy()->addDays(4)->toDateString();
            $cursor->addWeek();
            $number++;
        }

        return $weeks;
    }

    /**
     * @return list<int>
     */
    private function revisionWeeks(int $weekCount): array
    {
        if ($weekCount < 4) {
            return [];
        }

        $weeks = [$weekCount];
        for ($number = 5; $number < $weekCount - 1; $number += 5) {
            $weeks[] = $number;
        }

        return $weeks;
    }

    /**
     * @return list<CurriculumItem>
     */
    private function orderedItems(int $curriculumId): array
    {
        $items = CurriculumItem::query()
            ->where('curriculum_id', $curriculumId)
            ->get()
            ->all();

        usort($items, function (CurriculumItem $left, CurriculumItem $right): int {
            $byCode = strnatcasecmp((string) $left->code, (string) $right->code);

            return $byCode !== 0
                ? $byCode
                : (((int) $left->source_page <=> (int) $right->source_page)
                    ?: ($left->id <=> $right->id));
        });

        return $items;
    }

    /**
     * @param  list<CurriculumItem>  $items
     * @param  list<int>  $itemIds
     */
    private function topicFromItems(array $items, array $itemIds, int $weekNumber): string
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[$item->id] = $item;
        }

        $first = $byId[$itemIds[0]] ?? null;
        $label = trim((string) ($first?->sub_strand ?: $first?->strand ?: ''));

        if ($label === '') {
            $label = 'Curriculum block '.($first?->code ?? $weekNumber);
        }

        return mb_substr($label, 0, 255);
    }
}
