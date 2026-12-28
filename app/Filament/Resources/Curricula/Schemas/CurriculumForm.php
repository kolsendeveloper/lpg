<?php

namespace App\Filament\Resources\Curricula\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CurriculumForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('level_group')
                    ->required(),
                TextInput::make('class')
                    ->required(),
                TextInput::make('subject')
                    ->required(),
                TextInput::make('version')
                    ->required(),
                TextInput::make('status')
                    ->required()
                    ->default('draft'),
            ]);
    }
}
