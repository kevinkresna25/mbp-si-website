<?php

namespace App\Filament\Resources\Relawan\Tables;

use App\Enums\StatusPengajuan;
use App\Enums\StatusSumbanganRelawan;
use App\Filament\Resources\Relawan\RelawanResource;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

class RelawanTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $query->with(['user.jamaah']);

                if (! self::bisaLihatKeuangan()) {
                    return $query;
                }

                return $query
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
                    ]);
            })
            ->defaultSort('nomor', 'asc')
            ->checkIfRecordIsSelectableUsing(fn (Relawan $record): bool => $record->isDraf())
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
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Relawan $record): string => $record->isDraf() ? 'Draf' : 'Terverifikasi')
                    ->color(fn (string $state): string => $state === 'Terverifikasi' ? 'success' : 'warning'),
                TextColumn::make('aktif')
                    ->label('Aktif')
                    ->badge()
                    ->state(fn (Relawan $record): ?bool => $record->isDraf() ? null : $record->aktif)
                    ->formatStateUsing(fn (?bool $state): ?string => match ($state) {
                        true => 'Aktif',
                        false => 'Nonaktif',
                        null => null,
                    })
                    ->color(fn (?bool $state): string => $state ? 'success' : 'gray')
                    ->placeholder('—'),
                TextColumn::make('sisa_hak')
                    ->label('Sisa hak')
                    ->state(fn (Relawan $record): int => (int) ($record->getAttribute('hak_diterima_sum') ?? 0) - (int) ($record->getAttribute('dicairkan_sum') ?? 0))
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->alignEnd()
                    ->visible(fn (): bool => self::bisaLihatKeuangan()),
                TextColumn::make('menunggu_konfirmasi')
                    ->label('Menunggu konfirmasi')
                    ->state(fn (Relawan $record): int => (int) ($record->getAttribute('menunggu_konfirmasi_count') ?? 0))
                    ->alignEnd()
                    ->visible(fn (): bool => self::bisaLihatKeuangan()),
            ])
            ->recordActions([
                self::aksiVerifikasi(),
                self::aksiUbahDraf(),
                self::aksiHapusDraf(),
                self::aksiAturAktif(false),
                self::aksiAturAktif(true),
            ])
            ->toolbarActions([
                self::aksiVerifikasiTerpilih(),
            ]);
    }

    private static function aksiVerifikasi(): Action
    {
        return Action::make('verifikasi')
            ->label('Verifikasi')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Verifikasi relawan')
            ->modalDescription(fn (Relawan $record): HtmlString => RelawanResource::deskripsiVerifikasi(collect([$record])))
            ->modalSubmitActionLabel('Verifikasi')
            ->visible(fn (Relawan $record): bool => Gate::allows('verifikasi', $record))
            ->authorize('verifikasi')
            ->action(function (Relawan $record, Action $action): void {
                RelawanResource::jalankan($action, function (User $oleh) use ($record): string {
                    $jumlah = app(RelawanLayanan::class)->verifikasi([$record->id], $oleh);

                    if ($jumlah === 0) {
                        Notification::make()
                            ->warning()
                            ->title('Relawan ini sudah diverifikasi sebelumnya.')
                            ->send();

                        return '';
                    }

                    return "Relawan {$record->kode()} berhasil diverifikasi.";
                });
            });
    }

    private static function aksiVerifikasiTerpilih(): BulkAction
    {
        return BulkAction::make('verifikasiTerpilih')
            ->label('Verifikasi terpilih')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Verifikasi relawan')
            ->modalDescription(fn (Collection $records): HtmlString => RelawanResource::deskripsiVerifikasi($records))
            ->modalSubmitActionLabel('Verifikasi')
            ->visible(fn (): bool => Gate::allows('verifikasi', Relawan::class))
            ->authorize('verifikasi')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, BulkAction $action): void {
                RelawanResource::jalankan($action, function (User $oleh) use ($records): string {
                    $jumlah = app(RelawanLayanan::class)->verifikasi($records->pluck('id')->all(), $oleh);

                    if ($jumlah === 0) {
                        Notification::make()
                            ->warning()
                            ->title('Tidak ada relawan draf untuk diverifikasi.')
                            ->send();

                        return '';
                    }

                    return "{$jumlah} relawan berhasil diverifikasi.";
                });
            });
    }

    private static function aksiUbahDraf(): Action
    {
        return Action::make('ubah')
            ->label('Ubah')
            ->icon('heroicon-o-pencil-square')
            ->modalHeading(fn (Relawan $record): string => "Ubah draf relawan {$record->kode()}")
            ->modalSubmitActionLabel('Simpan')
            ->visible(fn (Relawan $record): bool => Gate::allows('ubahDraf', $record))
            ->authorize('ubahDraf')
            ->fillForm(fn (Relawan $record): array => [
                'user_id' => $record->user_id,
                'nomor' => $record->nomor,
            ])
            ->schema(fn (Relawan $record): array => [
                RelawanResource::selectJamaah($record),
                RelawanResource::inputNomor(),
            ])
            ->action(function (array $data, Relawan $record, Action $action): void {
                RelawanResource::jalankan($action, function (User $oleh) use ($data, $record): string {
                    $diubah = app(RelawanLayanan::class)->ubahDraf(
                        $record,
                        (int) ($data['user_id'] ?? 0),
                        (int) ($data['nomor'] ?? 0),
                        $oleh,
                    );

                    return "Draf relawan {$diubah->kode()} diperbarui.";
                });
            });
    }

    private static function aksiHapusDraf(): Action
    {
        return Action::make('hapus')
            ->label('Hapus')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (Relawan $record): string => "Hapus draf relawan {$record->kode()}?")
            ->modalDescription('Draf ini akan dihapus dan nomornya dapat dipilih lagi.')
            ->modalSubmitActionLabel('Hapus')
            ->visible(fn (Relawan $record): bool => Gate::allows('hapusDraf', $record))
            ->authorize('hapusDraf')
            ->action(function (Relawan $record, Action $action): void {
                $kode = $record->kode();

                RelawanResource::jalankan($action, function (User $oleh) use ($record, $kode): string {
                    app(RelawanLayanan::class)->hapusDraf($record, $oleh);

                    return "Draf relawan {$kode} dihapus.";
                });
            });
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
                RelawanResource::jalankan($action, function (User $oleh) use ($record, $targetAktif): string {
                    app(RelawanLayanan::class)->aturAktif($record, $targetAktif, $oleh);

                    return $targetAktif ? 'Relawan diaktifkan.' : 'Relawan dinonaktifkan.';
                });
            });
    }

    private static function bisaLihatKeuangan(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->bisaLihatKeuangan();
    }
}
