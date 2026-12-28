<?php

namespace App\Filament\Resources\Weeks\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class WeekForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('term_id')
                    ->required()
                    ->numeric(),
                TextInput::make('number')
                    ->required()
                    ->numeric(),
                DatePicker::make('week_ending'),
                TextInput::make('topic'),
                Textarea::make('keywords')
                    ->columnSpanFull(),
                Textarea::make('resources')
                    ->columnSpanFull(),
                Textarea::make('summary')
                    ->columnSpanFull(),
                Textarea::make('teacher_note')
                    ->columnSpanFull(),
            ]);
    }
}
