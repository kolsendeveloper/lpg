<?php

namespace App\Filament\Resources\GenerationLogs\Pages;

use App\Filament\Resources\GenerationLogs\GenerationLogResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditGenerationLog extends EditRecord
{
    protected static string $resource = GenerationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
