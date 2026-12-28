<?php

namespace App\Filament\Resources\AcademicYears\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AcademicYearForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Academic year name')
                    ->placeholder('2026/2027')
                    ->required()
                    ->maxLength(100)
                    ->unique(ignoreRecord: true),
                DatePicker::make('start_date')
                    ->required(),
                DatePicker::make('end_date')
                    ->required()
                    ->afterOrEqual('start_date'),
                Toggle::make('is_active')
                    ->label('Active academic year')
                    ->default(false),
            ]);
    }
}
