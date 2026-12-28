<?php

namespace App\Services\Generation;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiClient
{
    /**
     * @param  list<array{text?: string, image_base64?: string|null, image_mime_type?: string|null}>  $documents
     * @return array{data: array<string, mixed>, input_tokens: int, output_tokens: int, cost_cents: int, model: string}
     */
    public function generateJson(string $prompt, array $documents = [], int $timeout = 150): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('Gemini is not configured. Set GEMINI_API_KEY to use AI generation.');
        }

        $parts = [['text' => $prompt]];
        foreach ($documents as $document) {
            if (filled($document['text'] ?? null)) {
                $parts[] = ['text' => (string) $document['text']];
            }
            if (filled($document['image_base64'] ?? null) && filled($document['image_mime_type'] ?? null)) {
                $parts[] = [
                    'inline_data' => [
                        'mime_type' => (string) $document['image_mime_type'],
                        'data' => (string) $document['image_base64'],
                    ],
                ];
            }
        }

        $model = (string) config('services.gemini.model');
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent';

        try {
            $response = Http::acceptJson()
                ->timeout($timeout)
                ->post($url.'?key='.urlencode($apiKey), [
                    'contents' => [['role' => 'user', 'parts' => $parts]],
                    'generationConfig' => [
                        'responseMimeType' => 'application/json',
                        'temperature' => 0,
                    ],
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Gemini could not be reached. Check the network and retry.');
        }

        if ($response->failed()) {
            throw new RuntimeException('Gemini request failed with HTTP status '.$response->status().'.');
        }

        $text = $response->json('candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini returned no content.');
        }

        try {
            $data = json_decode($text, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('Gemini returned invalid JSON.');
        }

        if (! is_array($data) || (array_is_list($data) && $data !== [])) {
            throw new RuntimeException('Gemini must return a JSON object.');
        }

        $inputTokens = (int) ($response->json('usageMetadata.promptTokenCount') ?? 0);
        $outputTokens = (int) ($response->json('usageMetadata.candidatesTokenCount') ?? 0);
        $inputCents = (int) config('services.gemini.input_cents_per_million_tokens', 8);
        $outputCents = (int) config('services.gemini.output_cents_per_million_tokens', 30);
        $costCents = (int) ceil(
            ($inputTokens / 1_000_000) * $inputCents + ($outputTokens / 1_000_000) * $outputCents
        );

        return [
            'data' => $data,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'cost_cents' => $costCents,
            'model' => $model,
        ];
    }
}
