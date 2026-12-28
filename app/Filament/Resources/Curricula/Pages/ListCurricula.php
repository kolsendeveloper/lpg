<?php

namespace App\Filament\Resources\Curricula\Pages;

use App\Filament\Resources\Curricula\CurriculumResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCurricula extends ListRecords
{
    protected static string $resource = CurriculumResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('uploadPdf')
                ->label('Upload curriculum PDF')
                ->icon(Heroicon::OutlinedCloudArrowUp)
                ->color('primary')
                ->url(route('superadmin.curriculum-imports.index')),
        ];
    }
}
