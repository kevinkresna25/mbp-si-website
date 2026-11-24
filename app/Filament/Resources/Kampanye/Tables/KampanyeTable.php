<?php

namespace App\Filament\Resources\Kampanye\Tables;

use App\Models\Kampanye;
use App\Support\Rupiah;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KampanyeTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('dana'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('urutan')->orderBy('id'))
            ->columns([
                TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('dana.nama')
                    ->label('Dana'),
                TextColumn::make('target')
                    ->label('Target')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd(),
                TextColumn::make('terkumpul')
                    ->label('Terkumpul')
                    ->state(fn (Kampanye $record): string => Rupiah::format($record->terkumpul()))
                    ->alignEnd(),
                TextColumn::make('persen')
                    ->label('Persen')
                    ->state(fn (Kampanye $record): string => $record->persen($record->terkumpul()).'%')
                    ->alignEnd(),
                TextColumn::make('periode')
                    ->label('Periode')
                    ->state(function (Kampanye $record): string {
                        $mulai = $record->mulai->locale('id')->translatedFormat('j M Y');

                        if ($record->selesai === null) {
                            return "Mulai {$mulai}";
                        }

                        return "{$mulai} – {$record->selesai->locale('id')->translatedFormat('j M Y')}";
                    }),
                IconColumn::make('aktif')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
