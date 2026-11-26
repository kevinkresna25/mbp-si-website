<?php

namespace App\Filament\Resources\Kategori\Tables;

use App\Enums\JenisKategori;
use App\Filament\Resources\Kategori\Schemas\KategoriForm;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class KategoriTable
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
                    ->badge()
                    ->formatStateUsing(function (JenisKategori|string|null $state): string {
                        if ($state instanceof JenisKategori) {
                            return $state->label();
                        }

                        return JenisKategori::tryFrom((string) $state)?->label() ?? (string) $state;
                    })
                    ->color(function (JenisKategori|string|null $state): string {
                        $jenis = $state instanceof JenisKategori ? $state : JenisKategori::tryFrom((string) $state);

                        return $jenis === JenisKategori::Pemasukan ? 'success' : 'warning';
                    }),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('jenis')
                    ->label('Jenis')
                    ->options(KategoriForm::jenisOptions()),
                TernaryFilter::make('aktif')
                    ->label('Aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->authorizationTooltip(),
            ]);
    }
}
