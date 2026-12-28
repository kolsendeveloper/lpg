<?php

namespace App\Filament\Resources\Weeks;

use App\Filament\Resources\Weeks\Pages\CreateWeek;
use App\Filament\Resources\Weeks\Pages\EditWeek;
use App\Filament\Resources\Weeks\Pages\ListWeeks;
use App\Filament\Resources\Weeks\Schemas\WeekForm;
use App\Filament\Resources\Weeks\Tables\WeeksTable;
use App\Models\Week;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WeekResource extends Resource
{
    protected static ?string $model = Week::class;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isSuperadmin();
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return WeekForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WeeksTable::configure($table);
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
            'index' => ListWeeks::route('/'),
            'create' => CreateWeek::route('/create'),
            'edit' => EditWeek::route('/{record}/edit'),
        ];
    }
}
