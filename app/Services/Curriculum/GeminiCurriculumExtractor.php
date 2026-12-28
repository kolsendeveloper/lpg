<?php

namespace App\Services\Curriculum;

use App\Models\Curriculum;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiCurriculumExtractor implements CurriculumExtractor
{
    public function extract(Curriculum $curriculum, array $pages): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('Gemini is not configured. Set GEMINI_API_KEY before processing curriculum imports.');
        }

        $parts = [['text' => $this->prompt($curriculum)]];
        foreach ($pages as $page) {
            $parts[] = [
                'text' => sprintf(
                    "SOURCE PAGE %d (%s; extracted text follows):\n%s",
                    $page['page_number'],
                    $page['extract'] ? 'extract rows from this page' : 'context only; do not extract rows',
                    $page['text']
                ),
            ];
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $page['image_mime_type'],
                    'data' => $page['image_base64'],
                ],
            ];
        }

        $model = (string) config('services.gemini.model');
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent';

        try {
            $response = Http::acceptJson()
                ->timeout(150)
                ->post($url.'?key='.urlencode($apiKey), [
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0,
                    ],
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Gemini curriculum extraction could not connect. Check the network and retry the queued job.');
        }

        if ($response->failed()) {
            throw new RuntimeException('Gemini curriculum extraction failed with HTTP status '.$response->status().'.');
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini returned no curriculum extraction content.');
        }

        try {
            $payload = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('Gemini returned invalid JSON for the curriculum extraction.');
        }

        $rows = $payload['rows'] ?? null;
        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new RuntimeException('Gemini output must be a JSON object containing a rows array.');
        }

        return array_map(function ($row): array {
            if (! is_array($row)) {
                throw new RuntimeException('Gemini returned a curriculum row that was not a JSON object.');
            }

            return [
                'strand' => $this->asNullableString($row['strand'] ?? null),
                'sub_strand' => $this->asNullableString($row['sub_strand'] ?? null),
                'type' => $this->asNullableString($row['type'] ?? null),
                'parent_code' => $this->asNullableString($row['parent_code'] ?? null),
                'code' => $this->asNullableString($row['code'] ?? null),
                'description' => $this->asNullableString($row['description'] ?? null),
                'source_page' => $row['source_page'] ?? null,
            ];
        }, $rows);
    }

    private function prompt(Curriculum $curriculum): string
    {
        return implode("\n", [
            'Extract curriculum rows only from source pages explicitly marked for extraction.',
            'Copy strand names, sub-strands, codes, parent codes, types and descriptions exactly as printed. Never paraphrase, correct, complete or invent text.',
            'Return only valid JSON with this shape: {"rows":[{"strand":string|null,"sub_strand":string|null,"type":"indicator"|"learning outcome"|null,"parent_code":string|null,"code":string|null,"description":string|null,"source_page":integer}]}',
            'The source_page must exactly match the SOURCE PAGE number given with the image.',
            'If a field is unclear or absent, return null. Do not infer missing curriculum information.',
            'Curriculum metadata: level_group='.json_encode($curriculum->level_group, JSON_THROW_ON_ERROR)
                .'; class='.json_encode($curriculum->class, JSON_THROW_ON_ERROR)
                .'; subject='.json_encode($curriculum->subject, JSON_THROW_ON_ERROR)
                .'; version='.json_encode($curriculum->version, JSON_THROW_ON_ERROR),
        ]);
    }

    private function asNullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_scalar($value) ? trim((string) $value) : null;
    }
}
