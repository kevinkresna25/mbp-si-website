<?php

namespace App\Filament\Resources\Relawan\Tables;

use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Exceptions\RelawanException;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

class RelawanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['user.jamaah'])
                ->withSum([
                    'sumbangan as hak_diterima_sum' => fn (Builder $sub): Builder => $sub
                        ->where('status', StatusSumbanganRelawan::Diterima)
                        ->whereHas('transaksi', fn (Builder $transaksi): Builder => $transaksi->berlaku()),
                ], 'hak')
                ->withSum([
                    'pengajuan as dicairkan_sum' => fn (Builder $sub): Builder => $sub
                        ->where('status', StatusPengajuan::Disetujui),
                ], 'nominal')
                ->withCount([
                    'sumbangan as menunggu_konfirmasi_count' => fn (Builder $sub): Builder => $sub
                        ->where('status', StatusSumbanganRelawan::Menunggu),
                ]))
            ->defaultSort('nomor', 'asc')
            ->columns([
                TextColumn::make('nomor')
                    ->label('Nomor')
                    ->formatStateUsing(fn (Relawan $record): string => $record->kode())
                    ->sortable(),
                TextColumn::make('user.nama_lengkap')
                    ->label('Nama')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas(
                        'user',
                        fn (Builder $userQuery): Builder => $userQuery->cariNamaLengkap($search),
                    )),
                TextColumn::make('aktif')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                TextColumn::make('sisa_hak')
                    ->label('Sisa hak')
                    ->state(fn (Relawan $record): int => (int) ($record->getAttribute('hak_diterima_sum') ?? 0) - (int) ($record->getAttribute('dicairkan_sum') ?? 0))
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd(),
                TextColumn::make('menunggu_konfirmasi')
                    ->label('Menunggu konfirmasi')
                    ->state(fn (Relawan $record): int => (int) ($record->getAttribute('menunggu_konfirmasi_count') ?? 0))
                    ->alignEnd(),
            ])
            ->recordActions([
                self::aksiAturAktif(false),
                self::aksiAturAktif(true),
            ])
            ->toolbarActions([]);
    }

    private static function aksiAturAktif(bool $targetAktif): Action
    {
        return Action::make($targetAktif ? 'aktifkan' : 'nonaktifkan')
            ->label($targetAktif ? 'Aktifkan' : 'Nonaktifkan')
            ->icon($targetAktif ? 'heroicon-o-play-circle' : 'heroicon-o-pause-circle')
            ->color($targetAktif ? 'success' : 'warning')
            ->requiresConfirmation()
            ->modalHeading(fn (Relawan $record): string => ($targetAktif ? 'Aktifkan' : 'Nonaktifkan')." relawan {$record->kode()}?")
            ->modalDescription($targetAktif
                ? 'Ekor relawan ini akan kembali dicocokkan saat program relawan aktif.'
                : 'Ekor relawan ini tidak lagi dicocokkan untuk sumbangan baru. Sisa hak tetap bisa dicairkan.')
            ->visible(fn (Relawan $record): bool => $record->aktif !== $targetAktif && Gate::allows('aturAktif', $record))
            ->authorize('aturAktif')
            ->action(function (Relawan $record, Action $action) use ($targetAktif): void {
                $oleh = auth()->user();

                if (! $oleh instanceof User) {
                    $action->halt();

                    return;
                }

                try {
                    app(RelawanLayanan::class)->aturAktif($record, $targetAktif, $oleh);
                } catch (RelawanException|AuthorizationException $e) {
                    Notification::make()
                        ->danger()
                        ->title($e->getMessage())
                        ->send();

                    $action->halt();

                    return;
                }

                Notification::make()
                    ->success()
                    ->title($targetAktif ? 'Relawan diaktifkan.' : 'Relawan dinonaktifkan.')
                    ->send();
            });
    }
}
