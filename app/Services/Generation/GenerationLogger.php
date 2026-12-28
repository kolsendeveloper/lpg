<?php

namespace App\Services\Generation;

use App\Models\GenerationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class GenerationLogger
{
    /**
     * @param  array{input_tokens?: int, output_tokens?: int, cost_cents?: int, model?: string}|null  $usage
     */
    public function success(User $user, string $kind, ?array $usage = null, ?Model $target = null): GenerationLog
    {
        return $this->record($user, $kind, 'success', $usage, $target);
    }

    /**
     * @param  array{input_tokens?: int, output_tokens?: int, cost_cents?: int, model?: string}|null  $usage
     */
    public function failure(User $user, string $kind, ?array $usage = null, ?Model $target = null): GenerationLog
    {
        return $this->record($user, $kind, 'failed', $usage, $target);
    }

    /**
     * @param  array{input_tokens?: int, output_tokens?: int, cost_cents?: int, model?: string}|null  $usage
     */
    private function record(User $user, string $kind, string $status, ?array $usage, ?Model $target): GenerationLog
    {
        return GenerationLog::create([
            'user_id' => $user->id,
            'kind' => $kind,
            'model' => $usage['model'] ?? (string) config('services.gemini.model'),
            'input_tokens' => (int) ($usage['input_tokens'] ?? 0),
            'output_tokens' => (int) ($usage['output_tokens'] ?? 0),
            'cost_cents' => (int) ($usage['cost_cents'] ?? 0),
            'status' => $status,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
        ]);
    }
}
