<?php

namespace App\Filament\Pages;

use App\Services\SettingsService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Health extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?string $navigationLabel = 'Health';

    protected static ?string $title = 'Health';

    protected static ?int $navigationSort = 80;

    protected string $view = 'filament.pages.health';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperadmin();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $settings = app(SettingsService::class);

        $dbOk = true;
        $dbError = null;
        try {
            DB::select('select 1');
        } catch (\Throwable $e) {
            $dbOk = false;
            $dbError = $e->getMessage();
        }

        $heartbeat = $settings->get('queue_heartbeat_at');
        $heartbeatAt = is_string($heartbeat) ? now()->tryParse($heartbeat) : null;
        $heartbeatAgeSeconds = $heartbeatAt?->diffInSeconds(now());
        $heartbeatStale = $heartbeatAt === null || $heartbeatAgeSeconds > 120;

        $diskFree = @disk_free_space(base_path());
        $diskTotal = @disk_total_space(base_path());

        $failedJobs = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $queuedJobs = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        $lastAi = null;
        if (Schema::hasTable('generation_logs')) {
            $row = DB::table('generation_logs')->orderByDesc('created_at')->first();
            $lastAi = $row ? [
                'status' => $row->status ?? null,
                'kind' => $row->kind ?? null,
                'created_at' => $row->created_at ?? null,
            ] : null;
        }

        $uploadsBytes = $this->directorySize(storage_path('app'));

        return [
            'dbOk' => $dbOk,
            'dbError' => $dbError,
            'heartbeatAt' => $heartbeatAt,
            'heartbeatAgeSeconds' => $heartbeatAgeSeconds,
            'heartbeatStale' => $heartbeatStale,
            'diskFree' => $diskFree,
            'diskTotal' => $diskTotal,
            'failedJobs' => $failedJobs,
            'queuedJobs' => $queuedJobs,
            'lastAi' => $lastAi,
            'uploadsBytes' => $uploadsBytes,
            'appEnv' => app()->environment(),
            'appVersion' => config('app.version', 'dev'),
            'lastBackupAt' => $settings->get('last_backup_at'),
        ];
    }

    private function directorySize(string $path): int
    {
        if (! is_dir($path)) {
            return 0;
        }

        $size = 0;
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $size += $file->getSize();
            }
        }

        return $size;
    }
}
