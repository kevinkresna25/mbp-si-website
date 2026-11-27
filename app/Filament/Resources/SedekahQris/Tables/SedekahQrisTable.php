<?php

namespace App\Filament\Resources\SedekahQris\Tables;

use App\Enums\StatusSedekahQris;
use App\Models\SedekahQris;
use App\Support\Rupiah;
use Carbon\CarbonInterface;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SedekahQrisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['user.jamaah', 'dana']))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->formatStateUsing(fn (mixed $state): ?string => $state instanceof CarbonInterface
                        ? $state->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i').' WIB'
                        : null)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('user.nama_lengkap')
                    ->label('Nama')
                    ->description(fn (SedekahQris $record): ?string => $record->sembunyikan_nama ? 'Disembunyikan' : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'user',
                        fn (Builder $userQuery): Builder => $userQuery->cariNamaLengkap($search),
                    )),
                TextColumn::make('dana.nama')
                    ->label('Tujuan'),
                TextColumn::make('nominal')
                    ->label('Nominal')
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (SedekahQris $record): string => $record->statusTampil())
                    ->color(fn (string $state): string => match ($state) {
                        'Menunggu pembayaran' => 'warning',
                        'Lunas' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('sumber_lunas')
                    ->label('Sumber')
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'bsi' => 'BSI',
                        'simulasi' => 'Simulasi',
                        default => $state,
                    })
                    ->placeholder('—')
                    ->visibleFrom('md'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        StatusSedekahQris::Menunggu->value => StatusSedekahQris::Menunggu->label(),
                        'kedaluwarsa' => 'Kedaluwarsa',
                        StatusSedekahQris::Lunas->value => StatusSedekahQris::Lunas->label(),
                        StatusSedekahQris::Dibatalkan->value => StatusSedekahQris::Dibatalkan->label(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $sekarang = now('Asia/Jakarta')->format('Y-m-d H:i:s');

                        return match ($data['value'] ?? null) {
                            StatusSedekahQris::Menunggu->value => $query
                                ->where('status', StatusSedekahQris::Menunggu)
                                ->where('kedaluwarsa_at', '>', $sekarang),
                            'kedaluwarsa' => $query
                                ->where('status', StatusSedekahQris::Menunggu)
                                ->where('kedaluwarsa_at', '<=', $sekarang),
                            StatusSedekahQris::Lunas->value => $query
                                ->where('status', StatusSedekahQris::Lunas),
                            StatusSedekahQris::Dibatalkan->value => $query
                                ->where('status', StatusSedekahQris::Dibatalkan),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
