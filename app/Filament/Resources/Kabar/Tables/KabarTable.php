<?php

namespace App\Filament\Resources\Kabar\Tables;

use Carbon\CarbonInterface;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class KabarTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('judul')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->formatStateUsing(fn (mixed $state): ?string => $state instanceof CarbonInterface
                        ? $state->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i')
                        : null)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('sematkan_sampai')
                    ->label('Paling atas sampai')
                    ->formatStateUsing(fn (mixed $state): ?string => $state instanceof CarbonInterface
                        ? $state->locale('id')->translatedFormat('d M Y')
                        : null)
                    ->placeholder('—')
                    ->sortable()
                    ->visibleFrom('md'),
                IconColumn::make('tampil')
                    ->label('Tampil')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                self::hapusAction(),
            ])
            ->toolbarActions([]);
    }

    public static function hapusAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription('Kabar dan gambarnya dihapus permanen.');
    }
}
