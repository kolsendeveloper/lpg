<?php

namespace App\Services\Generation;

use App\Models\Term;
use RuntimeException;

class GeminiSchemeDocumentParser implements SchemeDocumentParser
{
    public function __construct(private GeminiClient $client) {}

    public function parse(Term $term, array $pages): array
    {
        $items = $term->curriculum?->items()->orderBy('code')->get() ?? collect();
        $allowedCodes = [];
        foreach ($items as $item) {
            $allowedCodes[mb_strtoupper((string) $item->code)] = (string) $item->code;
        }

        if ($allowedCodes === []) {
            throw new RuntimeException('The chosen curriculum has no published items to match scheme codes against.');
        }

        $prompt = implode("\n", [
            'Read the uploaded weekly scheme from the provided source pages and extract every week.',
            'Copy week numbers, week endings, topics, keywords, resources and curriculum codes exactly as printed.',
            'Only codes from the approved curriculum code list may be placed in "codes". Any other code you see must be listed in "unknown_codes".',
            'Never invent, correct or complete curriculum codes, topics or week numbers. If a field is unclear, return null.',
            'Return only valid JSON with shape: {"weeks":[{"number":integer,"week_ending":"YYYY-MM-DD"|null,"topic":string|null,"codes":[string],"keywords":[string],"resources":[string],"summary":string|null,"lesson_count_estimate":integer|null}],"unknown_codes":[string]}',
            'Approved curriculum codes:',
            implode(', ', array_values($allowedCodes)),
        ]);

        $documents = array_map(fn (array $page): array => [
            'text' => sprintf("SOURCE PAGE %d:\n%s", $page['page_number'], $page['text']),
            'image_base64' => $page['image_base64'],
            'image_mime_type' => $page['image_mime_type'],
        ], $pages);

        $result = $this->client->generateJson($prompt, $documents);
        $usage = [
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
            'cost_cents' => $result['cost_cents'],
            'model' => $result['model'],
        ];

        $rawWeeks = $result['data']['weeks'] ?? null;
        if (! is_array($rawWeeks) || $rawWeeks === []) {
            throw new RuntimeException('No weekly scheme rows were found in the uploaded document.');
        }

        $maxLessons = max(1, count($term->lesson_days ?? []));
        $weeks = [];
        $seenNumbers = [];
        $unknownCodes = [];

        foreach ($rawWeeks as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            $number = filter_var($entry['number'] ?? null, FILTER_VALIDATE_INT);
            if ($number === false || $number < 1 || $number > 52 || isset($seenNumbers[$number])) {
                continue;
            }
            $seenNumbers[$number] = true;

            $codes = [];
            if (is_array($entry['codes'] ?? null)) {
                foreach ($entry['codes'] as $code) {
                    if (! is_string($code) || trim($code) === '') {
                        continue;
                    }
                    $normalized = mb_strtoupper(trim($code));
                    if (isset($allowedCodes[$normalized])) {
                        $codes[$normalized] = $allowedCodes[$normalized];
                    } else {
                        $unknownCodes[$normalized] = trim($code);
                    }
                }
            }

            $weekEnding = is_string($entry['week_ending'] ?? null) ? trim($entry['week_ending']) : null;
            if ($weekEnding !== null && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekEnding)) {
                $weekEnding = null;
            }

            $estimate = filter_var($entry['lesson_count_estimate'] ?? null, FILTER_VALIDATE_INT);

            $weeks[] = [
                'number' => $number,
                'week_ending' => $weekEnding,
                'topic' => $this->nullableString($entry['topic'] ?? null, 255),
                'codes' => array_values($codes),
                'keywords' => $this->stringList($entry['keywords'] ?? null, 10, 80),
                'resources' => $this->stringList($entry['resources'] ?? null, 20, 255),
                'summary' => $this->nullableString($entry['summary'] ?? null, 1000),
                'lesson_count_estimate' => $estimate === false ? null : min($maxLessons, max(1, $estimate)),
            ];
        }

        if ($weeks === []) {
            throw new RuntimeException('The uploaded document did not contain valid numbered weeks.');
        }

        usort($weeks, fn (array $left, array $right): int => $left['number'] <=> $right['number']);

        return [
            'weeks' => $weeks,
            'unknown_codes' => array_values($unknownCodes),
            'usage' => $usage,
        ];
    }

    private function nullableString(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }

    /**
     * @return list<string>
     */
    private function stringList(mixed $value, int $limit, int $maxLength): array
    {
        if (! is_array($value)) {
            return [];
        }

        $result = [];
        foreach ($value as $item) {
            if (is_string($item) && trim($item) !== '') {
                $result[] = mb_substr(trim($item), 0, $maxLength);
                if (count($result) >= $limit) {
                    break;
                }
            }
        }

        return $result;
    }
}
