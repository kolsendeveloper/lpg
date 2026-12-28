<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('When')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('actor.name')
                    ->label('Actor')
                    ->placeholder('System')
                    ->searchable(),
                TextColumn::make('action')
                    ->searchable()
                    ->badge(),
                TextColumn::make('target_type')
                    ->label('Target type')
                    ->toggleable(),
                TextColumn::make('target_id')
                    ->label('Target ID')
                    ->toggleable(),
                TextColumn::make('ip')
                    ->label('IP')
                    ->toggleable(),
                TextColumn::make('metadata')
                    ->label('Metadata')
                    ->formatStateUsing(fn ($state): string => $state ? json_encode($state, JSON_UNESCAPED_SLASHES) : '')
                    ->limit(80)
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }
}
