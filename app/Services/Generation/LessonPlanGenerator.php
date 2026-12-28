<?php

namespace App\Services\Generation;

use App\Models\Week;

interface LessonPlanGenerator
{
    /**
     * @return array{lessons: list<array{day: string, minutes: int, objectives: list<string>, starter: ?string, main: ?string, plenary: ?string, support: ?string, challenge: ?string, assessment: ?string, homework: ?string}>, usage: array{input_tokens: int, output_tokens: int, cost_cents: int, model: string}}
     */
    public function generate(Week $week): array;
}
