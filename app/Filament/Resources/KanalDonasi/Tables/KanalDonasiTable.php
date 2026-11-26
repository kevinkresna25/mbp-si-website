<?php

namespace App\Filament\Resources\KanalDonasi\Tables;

use App\Models\KanalDonasi;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KanalDonasiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['dana', 'rekening']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('urutan')->orderBy('id'))
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('dana.nama')
                    ->label('Dana'),
                TextColumn::make('rekening.nama')
                    ->label('Rekening'),
                TextColumn::make('rekening.nomor')
                    ->label('Nomor rekening')
                    ->placeholder('—'),
                TextColumn::make('ada_qris')
                    ->label('QRIS')
                    ->badge()
                    ->state(fn (KanalDonasi $record): string => filled($record->qris) ? 'Ya' : 'Tidak')
                    ->color(fn (string $state): string => $state === 'Ya' ? 'success' : 'gray'),
                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->authorizationTooltip(),
            ]);
    }
}
