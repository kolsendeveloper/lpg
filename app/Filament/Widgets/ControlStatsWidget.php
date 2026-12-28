<?php

namespace App\Filament\Widgets;

use App\Models\GenerationLog;
use App\Models\User;
use App\Services\SettingsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ControlStatsWidget extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $usersTotal = User::query()->count();
        $usersNew = User::query()->where('created_at', '>=', now()->subDays(7))->count();
        $active = User::query()->whereNull('suspended_at')->count();
        $lessonsToday = Schema::hasTable('generation_logs')
            ? GenerationLog::query()->whereDate('created_at', today())->where('status', 'success')->count()
            : 0;

        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $queuedJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        $settings = app(SettingsService::class);
        $monthCostCents = 0;
        if (Schema::hasTable('generation_logs') && Schema::hasColumn('generation_logs', 'cost_cents')) {
            $monthCostCents = (int) GenerationLog::query()
                ->where('created_at', '>=', now()->startOfMonth())
                ->sum('cost_cents');
        }
        $cap = $settings->int('monthly_spend_cap');
        $capLabel = $cap > 0
            ? '$'.number_format($monthCostCents / 100, 2).' / $'.number_format($cap, 2)
            : '$'.number_format($monthCostCents / 100, 2);

        return [
            Stat::make('Users', $usersTotal)
                ->description("{$usersNew} new (7d) · {$active} active"),
            Stat::make('Lessons generated today', $lessonsToday),
            Stat::make('AI spend this month', $capLabel)
                ->description('Monthly cap: '.($cap > 0 ? '$'.number_format($cap, 2) : 'not set').($monthCostCents === 0 ? ' (cost tracking pending)' : ''))
                ->color($cap > 0 && $monthCostCents >= $cap * 100 ? 'danger' : 'success'),
            Stat::make('Queue', "{$queuedJobs} queued · {$failedJobs} failed")
                ->color($failedJobs > 0 ? 'danger' : 'success'),
        ];
    }
}
