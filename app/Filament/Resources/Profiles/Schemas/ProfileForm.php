<?php

namespace App\Filament\Resources\Profiles\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ProfileForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('user_id')
                    ->required()
                    ->numeric(),
                TextInput::make('school')
                    ->required(),
                TextInput::make('circuit'),
                TextInput::make('district'),
                TextInput::make('teacher'),
                TextInput::make('community_type'),
                Textarea::make('local_context')
                    ->columnSpanFull(),
                Textarea::make('resources')
                    ->columnSpanFull(),
                Textarea::make('special_needs')
                    ->columnSpanFull(),
            ]);
    }
}
