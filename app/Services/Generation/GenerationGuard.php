<?php

namespace App\Services\Generation;

use App\Models\GenerationLog;
use App\Models\User;
use App\Services\SettingsService;
use RuntimeException;

class GenerationGuard
{
    public function __construct(private SettingsService $settings) {}

    public function assertAllowed(User $user): void
    {
        if ($user->isSuspended()) {
            throw new RuntimeException('Your account is suspended and cannot generate plans.');
        }

        $monthSpendCents = (int) GenerationLog::query()
            ->where('created_at', '>=', now()->startOfMonth())
            ->sum('cost_cents');

        $status = $this->settings->aiAccessStatus($monthSpendCents);
        if (! $status['allowed']) {
            throw new RuntimeException((string) $status['reason']);
        }

        $limit = $user->daily_limit_override ?? $this->settings->int('default_daily_limit');
        if ($limit > 0) {
            $today = GenerationLog::query()
                ->whereBelongsTo($user)
                ->whereDate('created_at', today())
                ->where('status', 'success')
                ->count();

            if ($today >= $limit) {
                throw new RuntimeException('Your daily generation limit has been reached. Please try again tomorrow.');
            }
        }
    }
}
