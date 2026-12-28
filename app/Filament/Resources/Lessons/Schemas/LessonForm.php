<?php

namespace App\Filament\Resources\Lessons\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class LessonForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('week_id')
                    ->required()
                    ->numeric(),
                TextInput::make('day')
                    ->required(),
                TextInput::make('minutes')
                    ->required()
                    ->numeric(),
                Textarea::make('objectives')
                    ->columnSpanFull(),
                Textarea::make('starter')
                    ->columnSpanFull(),
                Textarea::make('main')
                    ->columnSpanFull(),
                Textarea::make('plenary')
                    ->columnSpanFull(),
                Textarea::make('support')
                    ->columnSpanFull(),
                Textarea::make('challenge')
                    ->columnSpanFull(),
                Textarea::make('assessment')
                    ->columnSpanFull(),
                Textarea::make('homework')
                    ->columnSpanFull(),
                Textarea::make('extra')
                    ->columnSpanFull(),
            ]);
    }
}
