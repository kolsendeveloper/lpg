<?php

namespace App\Filament\Resources\GenerationLogs\Pages;

use App\Filament\Resources\GenerationLogs\GenerationLogResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGenerationLog extends CreateRecord
{
    protected static string $resource = GenerationLogResource::class;
}
