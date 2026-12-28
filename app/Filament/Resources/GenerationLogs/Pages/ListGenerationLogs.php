<?php

namespace App\Filament\Resources\GenerationLogs\Pages;

use App\Filament\Resources\GenerationLogs\GenerationLogResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGenerationLogs extends ListRecords
{
    protected static string $resource = GenerationLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
