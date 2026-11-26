<?php

namespace App\Filament\Resources\Rekening\Tables;

use App\Enums\JenisRekening;
use App\Models\Rekening;
use App\Support\Keuangan;
use App\Support\Rupiah;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RekeningTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('jenis')
                    ->label('Jenis')
                    ->formatStateUsing(function (JenisRekening|string|null $state): string {
                        if ($state instanceof JenisRekening) {
                            return $state->label();
                        }

                        return JenisRekening::tryFrom((string) $state)?->label() ?? (string) $state;
                    }),
                TextColumn::make('bank')
                    ->label('Bank')
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('nomor')
                    ->label('Nomor rekening')
                    ->placeholder('—')
                    ->searchable(),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('saldo')
                    ->label('Saldo')
                    ->state(fn (Rekening $record): string => Rupiah::format(app(Keuangan::class)->saldoRekening($record->id)))
                    ->alignEnd(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->authorizationTooltip(),
            ]);
    }
}
