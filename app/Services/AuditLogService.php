<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogService
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function record(string $action, ?Model $target = null, array $metadata = []): AuditLog
    {
        return AuditLog::query()->create([
            'actor_id' => Auth::id(),
            'action' => $action,
            'target_type' => $target?->getMorphClass(),
            'target_id' => $target?->getKey(),
            'metadata' => $metadata ?: null,
            'ip' => Request::ip(),
        ]);
    }
}
