<?php

namespace App\Filament\Resources\PesanKontak\Tables;

use App\Filament\Resources\PesanKontak\PesanKontakResource;
use App\Models\PesanKontak;
use Carbon\CarbonInterface;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PesanKontakTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->recordUrl(fn (PesanKontak $record): string => PesanKontakResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->formatStateUsing(fn (mixed $state): ?string => $state instanceof CarbonInterface
                        ? $state->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i')
                        : null)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('nama')
                    ->label('Nama')
                    ->description(fn (PesanKontak $record): ?string => $record->user_id !== null
                        ? 'Dikirim dari akun terdaftar'
                        : null)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kontak')
                    ->label('Kontak')
                    ->url(fn (PesanKontak $record): ?string => $record->tautanBalas())
                    ->openUrlInNewTab()
                    ->searchable(),
                TextColumn::make('pesan')
                    ->label('Pesan')
                    ->limit(60)
                    ->placeholder('—')
                    ->visibleFrom('md'),
                TextColumn::make('dibaca_pada')
                    ->label('Status')
                    ->badge()
                    ->state(fn (PesanKontak $record): string => $record->sudahDibaca() ? 'Dibaca' : 'Belum dibaca')
                    ->color(fn (string $state): string => $state === 'Belum dibaca' ? 'warning' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('status_baca')
                    ->label('Status')
                    ->options([
                        'belum_dibaca' => 'Belum dibaca',
                        'sudah_dibaca' => 'Sudah dibaca',
                    ])
                    ->placeholder('Semua')
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'belum_dibaca' => $query->whereNull('dibaca_pada'),
                            'sudah_dibaca' => $query->whereNotNull('dibaca_pada'),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                self::hapusAction(),
            ])
            ->toolbarActions([]);
    }

    public static function hapusAction(): DeleteAction
    {
        return DeleteAction::make()
            ->modalDescription('Pesan kontak akan dihapus permanen.');
    }
}
