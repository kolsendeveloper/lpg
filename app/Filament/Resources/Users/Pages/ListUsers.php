<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Services\AuditLogService;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->using(function (array $data): Model {
                    $data['is_admin'] = in_array($data['role'] ?? 'user', ['admin', 'superadmin'], true);

                    $record = static::getModel()::query()->create($data);
                    app(AuditLogService::class)->record('user.created', $record, ['role' => $record->role]);

                    return $record;
                }),
        ];
    }
}
