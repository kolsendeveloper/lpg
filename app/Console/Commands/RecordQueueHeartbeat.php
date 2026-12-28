<?php

namespace App\Console\Commands;

use App\Services\SettingsService;
use Illuminate\Console\Command;

class RecordQueueHeartbeat extends Command
{
    protected $signature = 'app:record-queue-heartbeat';

    protected $description = 'Record a heartbeat timestamp so the health page can detect a stale queue worker/scheduler';

    public function handle(SettingsService $settings): int
    {
        $settings->set('queue_heartbeat_at', now()->toIso8601String());

        $this->info('Queue heartbeat recorded.');

        return self::SUCCESS;
    }
}
