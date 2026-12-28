<?php

namespace App\Filament\Resources\Curricula\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CurriculaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('level_group')
                    ->searchable(),
                TextColumn::make('class')
                    ->searchable(),
                TextColumn::make('subject')
                    ->searchable(),
                TextColumn::make('version')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'available' ? 'success' : 'warning'),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Items'),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('updated_at', 'desc');
    }
}
