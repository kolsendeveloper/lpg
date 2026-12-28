<?php

namespace App\Filament\Resources\GenerationLogs\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class GenerationLogForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                TextInput::make('kind')
                    ->required(),
                TextInput::make('model')
                    ->required(),
                TextInput::make('input_tokens')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('output_tokens')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('status')
                    ->required(),
            ]);
    }
}
