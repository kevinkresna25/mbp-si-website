<?php

namespace App\Filament\Resources\Unit\Tables;

use App\Models\Unit;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class UnitTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('induk')->withCount('anggota'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('urutan')->orderBy('id'))
            ->columns([
                TextColumn::make('nama')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('induk.nama')
                    ->label('Unit induk')
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
                TextColumn::make('anggota_count')
                    ->label('Anggota')
                    ->alignEnd(),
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
            ->modalDescription('Unit dan daftar anggotanya akan dihapus permanen.')
            ->before(function (DeleteAction $action, Unit $record): void {
                if ($record->anak()->exists()) {
                    Notification::make()
                        ->danger()
                        ->title('Hapus atau pindahkan Unit di bawahnya dulu.')
                        ->send();

                    $action->cancel();
                }
            });
    }
}
