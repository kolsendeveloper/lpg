<x-filament-panels::page>
    <div class="grid gap-6 md:grid-cols-2">
        <x-filament::section heading="Application">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Environment</dt><dd class="font-medium">{{ $appEnv }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Version</dt><dd class="font-medium">{{ $appVersion }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Database</dt><dd class="font-medium {{ $dbOk ? 'text-success-600' : 'text-danger-600' }}">{{ $dbOk ? 'OK' : 'Error' }}</dd></div>
                @if($dbError)
                    <div class="text-danger-600 break-words">{{ $dbError }}</div>
                @endif
            </dl>
        </x-filament::section>

        <x-filament::section heading="Queue / Scheduler heartbeat">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Last heartbeat</dt><dd class="font-medium">{{ $heartbeatAt ? $heartbeatAt->toDateTimeString() : 'Never' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Age</dt><dd class="font-medium {{ $heartbeatStale ? 'text-danger-600' : 'text-success-600' }}">{{ $heartbeatAgeSeconds !== null ? $heartbeatAgeSeconds.'s' : 'n/a' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Queued jobs</dt><dd class="font-medium">{{ $queuedJobs }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Failed jobs</dt><dd class="font-medium {{ $failedJobs > 0 ? 'text-danger-600' : '' }}">{{ $failedJobs }}</dd></div>
            </dl>
            @if($heartbeatStale)
                <p class="mt-3 text-sm text-danger-600">Heartbeat is stale. Ensure the scheduler is running (<code>php artisan schedule:work</code> or cron every minute) and a queue worker is running.</p>
            @endif
        </x-filament::section>

        <x-filament::section heading="Storage">
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Disk free</dt><dd class="font-medium">{{ $diskFree !== false ? number_format($diskFree / 1073741824, 2).' GB' : 'n/a' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Disk total</dt><dd class="font-medium">{{ $diskTotal !== false ? number_format($diskTotal / 1073741824, 2).' GB' : 'n/a' }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Uploads/storage size</dt><dd class="font-medium">{{ number_format($uploadsBytes / 1048576, 2) }} MB</dd></div>
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Last backup</dt><dd class="font-medium">{{ $lastBackupAt ?: 'Not recorded (placeholder)' }}</dd></div>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Last AI call">
            @if($lastAi)
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Status</dt><dd class="font-medium">{{ $lastAi['status'] ?? 'n/a' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Kind</dt><dd class="font-medium">{{ $lastAi['kind'] ?? 'n/a' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">At</dt><dd class="font-medium">{{ $lastAi['created_at'] ?? 'n/a' }}</dd></div>
                </dl>
            @else
                <p class="text-sm text-gray-500">No AI calls recorded yet.</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
