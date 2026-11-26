<?php

namespace App\Filament\Resources\Transaksi\Pages;

use App\Filament\Resources\Transaksi\Schemas\TransaksiForm;
use App\Filament\Resources\Transaksi\TransaksiResource;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Keuangan;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;

class ListTransaksi extends ListRecords
{
    protected static string $resource = TransaksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('catat')
                ->label('Catat Transaksi')
                ->icon('heroicon-o-plus')
                ->modalDescription('Uang masuk atau keluar sehari-hari, misalnya infaq Jumat atau bayar listrik.')
                ->visible(fn (): bool => Gate::allows('catat', Transaksi::class))
                ->schema(TransaksiForm::catatFields())
                ->action(function (array $data, Action $action): void {
                    TransaksiForm::jalankan(
                        $action,
                        fn (User $user): Transaksi => app(Keuangan::class)->catat(
                            TransaksiForm::ekstrakDataBiasa($data, null),
                            $user,
                        ),
                        'Transaksi berhasil dicatat.',
                    );
                }),
            Action::make('transfer')
                ->label('Transfer')
                ->icon('heroicon-o-arrows-right-left')
                ->color('gray')
                ->modalDescription('Memindahkan uang antar-Rekening dalam Dana yang sama, misalnya setor kas tunai ke bank. Bukan pemasukan atau pengeluaran.')
                ->visible(fn (): bool => Gate::allows('transfer', Transaksi::class))
                ->schema(TransaksiForm::transferFields())
                ->action(function (array $data, Action $action): void {
                    TransaksiForm::jalankan(
                        $action,
                        fn (User $user): array => app(Keuangan::class)->transfer(
                            (int) $data['dana_id'],
                            (int) $data['dari_rekening_id'],
                            (int) $data['ke_rekening_id'],
                            (int) $data['nominal'],
                            (string) $data['tanggal'],
                            filled($data['keterangan'] ?? null) ? (string) $data['keterangan'] : null,
                            $user,
                        ),
                        'Transfer antar-Rekening berhasil dicatat.',
                    );
                }),
            Action::make('pindahDana')
                ->label('Pindah Dana')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->modalDescription('Mengalihkan uang dari satu Dana ke Dana lain tanpa memindahkan uangnya, misalnya Operasional menalangi Pembangunan.')
                ->visible(fn (): bool => Gate::allows('pindahDana', Transaksi::class))
                ->schema(TransaksiForm::pindahDanaFields())
                ->action(function (array $data, Action $action): void {
                    TransaksiForm::jalankan(
                        $action,
                        fn (User $user): array => app(Keuangan::class)->pindahDana(
                            (int) $data['dari_dana_id'],
                            (int) $data['ke_dana_id'],
                            (int) $data['rekening_id'],
                            (int) $data['nominal'],
                            (string) $data['tanggal'],
                            (string) $data['alasan'],
                            $user,
                        ),
                        'Pindah Dana berhasil dicatat.',
                    );
                }),
            Action::make('saldoAwal')
                ->label('Saldo Awal')
                ->icon('heroicon-o-banknotes')
                ->color('gray')
                ->modalDescription('Saldo tiap Dana dan Rekening pada hari mulai memakai website. Tombol ini hilang sesudah Tutup Buku pertama.')
                ->visible(fn (): bool => Gate::allows('saldoAwal', Transaksi::class))
                ->schema(TransaksiForm::saldoAwalFields())
                ->action(function (array $data, Action $action): void {
                    TransaksiForm::jalankan(
                        $action,
                        fn (User $user): Transaksi => app(Keuangan::class)->saldoAwal(
                            (int) $data['dana_id'],
                            (int) $data['rekening_id'],
                            (int) $data['nominal'],
                            (string) $data['tanggal'],
                            $user,
                        ),
                        'Saldo Awal berhasil dicatat.',
                    );
                }),
        ];
    }
}
