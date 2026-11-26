<?php

namespace App\Filament\Resources\RekapQris\Tables;

use App\Models\RekapQris;
use App\Support\Qris\RekapQrisLayanan;
use App\Support\Rupiah;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RekapQrisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['dana', 'pembuat']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('sampai')->orderByDesc('id'))
            ->columns([
                TextColumn::make('periode')
                    ->label('Periode')
                    ->state(fn (RekapQris $record): string => RekapQrisLayanan::formatPeriode($record->mulai, $record->sampai))
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('sampai', $direction)->orderBy('id', $direction)),
                TextColumn::make('total_aplikasi')
                    ->label('Total aplikasi')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_web')
                    ->label('Dari web')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('sisa')
                    ->label('Sisa')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('dana.nama')
                    ->label('Dana'),
                TextColumn::make('pembuat.name')
                    ->label('Pembuat'),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
