<?php

namespace App\Services;

use App\Models\Setting;

class SettingsService
{
    public const DEFAULTS = [
        'ai_kill_switch' => false,
        'default_daily_limit' => 20,
        'monthly_spend_cap' => 100,
        'registration_open' => true,
        'maintenance_mode' => false,
    ];

    public function get(string $key, mixed $default = null): mixed
    {
        $default ??= self::DEFAULTS[$key] ?? null;
        $setting = Setting::query()->where('key', $key)->first();

        if (! $setting) {
            return $default;
        }

        $decoded = json_decode((string) $setting->value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $setting->value;
    }

    public function set(string $key, mixed $value): Setting
    {
        return Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value)],
        );
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key, false);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key, 0);
    }

    /**
     * @return array{allowed: bool, reason: string|null}
     */
    public function aiAccessStatus(int $monthSpendCents = 0): array
    {
        if ($this->bool('ai_kill_switch')) {
            return ['allowed' => false, 'reason' => 'AI generation is currently disabled by the administrator.'];
        }

        if ($this->bool('maintenance_mode')) {
            return ['allowed' => false, 'reason' => 'The system is in maintenance mode. Please try again later.'];
        }

        $cap = $this->int('monthly_spend_cap');
        if ($cap > 0 && $monthSpendCents >= $cap * 100) {
            return ['allowed' => false, 'reason' => 'The monthly AI spend cap has been reached. Please contact support.'];
        }

        return ['allowed' => true, 'reason' => null];
    }
}
