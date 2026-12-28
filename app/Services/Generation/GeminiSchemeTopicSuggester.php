<?php

namespace App\Services\Generation;

use App\Models\Term;
use RuntimeException;

class GeminiSchemeTopicSuggester implements SchemeTopicSuggester
{
    public function __construct(private GeminiClient $client) {}

    public function suggest(Term $term, array $weeks, array $items): array
    {
        if ((string) config('services.gemini.api_key') === '') {
            return ['suggestions' => [], 'usage' => null];
        }

        $itemsById = [];
        $codeLines = [];
        foreach ($items as $item) {
            $itemsById[$item['id']] = $item;
            $codeLines[] = sprintf('%d: %s — %s', $item['id'], $item['code'], $item['description'] ?? '');
        }

        $weekLines = [];
        foreach ($weeks as $week) {
            $codes = [];
            foreach ($week['item_ids'] as $itemId) {
                $codes[] = $itemsById[$itemId]['code'] ?? '';
            }
            $weekLines[] = sprintf(
                'Week %d (%s): codes %s',
                $week['number'],
                $week['is_revision'] ? 'revision' : 'new content',
                $codes === [] ? 'none' : implode(', ', $codes)
            );
        }

        $maxLessons = max(1, count($term->lesson_days ?? []));
        $prompt = implode("\n", [
            'You are assisting a teacher with a weekly scheme. The curriculum order, code allocation and week numbers are already fixed by code and MUST NOT be changed.',
            'Only suggest short topic names, keywords, brief summaries and realistic lesson-count estimates per week.',
            'Never invent, change or add curriculum codes. Revision weeks must remain revision topics.',
            'Return only valid JSON with shape: {"weeks":[{"number":integer,"topic":string,"keywords":[string],"summary":string|null,"lesson_count_estimate":integer}]}.',
            ' lesson_count_estimate must be an integer between 1 and '.$maxLessons.'.',
            'Approved curriculum items:',
            implode("\n", $codeLines),
            'Fixed weekly allocation:',
            implode("\n", $weekLines),
        ]);

        try {
            $result = $this->client->generateJson($prompt);
        } catch (RuntimeException) {
            return ['suggestions' => [], 'usage' => null];
        }

        $suggestions = [];
        $suggestedWeeks = $result['data']['weeks'] ?? null;
        if (! is_array($suggestedWeeks)) {
            return ['suggestions' => [], 'usage' => $this->usage($result)];
        }

        foreach ($suggestedWeeks as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $number = filter_var($entry['number'] ?? null, FILTER_VALIDATE_INT);
            if ($number === false || ! isset($weeks[$number - 1]) || $weeks[$number - 1]['number'] !== $number) {
                continue;
            }

            $topic = is_string($entry['topic'] ?? null) ? trim($entry['topic']) : null;
            $summary = is_string($entry['summary'] ?? null) ? trim($entry['summary']) : null;
            $keywords = [];
            if (is_array($entry['keywords'] ?? null)) {
                foreach ($entry['keywords'] as $keyword) {
                    if (is_string($keyword) && trim($keyword) !== '') {
                        $keywords[] = mb_substr(trim($keyword), 0, 80);
                        if (count($keywords) >= 10) {
                            break;
                        }
                    }
                }
            }
            $estimate = filter_var($entry['lesson_count_estimate'] ?? null, FILTER_VALIDATE_INT);

            $suggestions[$number] = [
                'topic' => $topic !== null && $topic !== '' ? mb_substr($topic, 0, 255) : null,
                'keywords' => $keywords,
                'summary' => $summary !== null && $summary !== '' ? mb_substr($summary, 0, 1000) : null,
                'lesson_count_estimate' => $estimate === false
                    ? $weeks[$number - 1]['lesson_count_estimate']
                    : min($maxLessons, max(1, $estimate)),
            ];
        }

        return ['suggestions' => $suggestions, 'usage' => $this->usage($result)];
    }

    /**
     * @param  array{data: array<string, mixed>, input_tokens: int, output_tokens: int, cost_cents: int, model: string}  $result
     * @return array{input_tokens: int, output_tokens: int, cost_cents: int, model: string}
     */
    private function usage(array $result): array
    {
        return [
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'cost_cents' => $result['cost_cents'],
            'model' => $result['model'],
        ];
    }
}
