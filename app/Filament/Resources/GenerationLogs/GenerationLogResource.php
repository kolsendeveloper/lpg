<?php

namespace App\Filament\Resources\GenerationLogs;

use App\Filament\Resources\GenerationLogs\Pages\CreateGenerationLog;
use App\Filament\Resources\GenerationLogs\Pages\EditGenerationLog;
use App\Filament\Resources\GenerationLogs\Pages\ListGenerationLogs;
use App\Filament\Resources\GenerationLogs\Schemas\GenerationLogForm;
use App\Filament\Resources\GenerationLogs\Tables\GenerationLogsTable;
use App\Models\GenerationLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class GenerationLogResource extends Resource
{
    protected static ?string $model = GenerationLog::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperadmin();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return GenerationLogForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GenerationLogsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGenerationLogs::route('/'),
            'create' => CreateGenerationLog::route('/create'),
            'edit' => EditGenerationLog::route('/{record}/edit'),
        ];
    }
}
