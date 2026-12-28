<?php

namespace App\Services\Generation;

use App\Models\Term;

interface SchemeTopicSuggester
{
    /**
     * @param  list<array{number: int, topic: string, lesson_count_estimate: int, item_ids: list<int>, is_revision: bool}>  $weeks
     * @param  list<array{id: int, code: string, description: ?string, strand: ?string}>  $items
     * @return array{suggestions: array<int, array{topic: ?string, keywords: list<string>, summary: ?string, lesson_count_estimate: int}>, usage: array{input_tokens: int, output_tokens: int, cost_cents: int, model: string}|null}
     */
    public function suggest(Term $term, array $weeks, array $items): array;
}
