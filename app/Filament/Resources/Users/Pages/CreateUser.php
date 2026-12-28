<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditLogService;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_admin'] = in_array($data['role'] ?? 'user', ['admin', 'superadmin'], true);

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogService::class)->record('user.created', $this->record, ['role' => $this->record->role]);
    }
}
