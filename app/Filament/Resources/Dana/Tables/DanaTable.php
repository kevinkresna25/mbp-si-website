<?php

namespace App\Filament\Resources\Dana\Tables;

use App\Models\Dana;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DanaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bawaan')
                    ->label('Bawaan')
                    ->badge()
                    ->state(fn (Dana $record): string => $record->isBawaan() ? 'Ya' : 'Tidak')
                    ->color(fn (string $state): string => $state === 'Ya' ? 'info' : 'gray'),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('saldo')
                    ->label('Saldo')
                    ->state(fn (Dana $record): string => Rupiah::format(app(Keuangan::class)->saldoDana($record->id)))
                    ->alignEnd(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->authorizationTooltip(),
            ]);
    }
}
