<?php

namespace App\Services\Generation;

use App\Models\Term;

interface SchemeDocumentParser
{
    /**
     * @param  list<array{page_number: int, text: string, image_base64: ?string, image_mime_type: ?string, scanned: bool}>  $pages
     * @return array{weeks: list<array{number: int, week_ending: ?string, topic: ?string, codes: list<string>, keywords: list<string>, resources: list<string>, summary: ?string, lesson_count_estimate: ?int}>, unknown_codes: list<string>, usage: array{input_tokens: int, output_tokens: int, cost_cents: int, model: string}|null}
     */
    public function parse(Term $term, array $pages): array;
}
