<?php

namespace App\Filament\Resources\RekapQris\Pages;

use App\Filament\Resources\RekapQris\RekapQrisResource;
use App\Models\RekapQris;
use App\Models\Relawan;
use App\Models\Setting;
use App\Models\User;
use App\Support\Qris\RekapQrisLayanan;
use App\Support\Relawan\RelawanLayanan;
use App\Support\Rupiah;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Gate;

class ListRekapQris extends ListRecords
{
    private const int MAX_NOMINAL = 1_000_000_000_000;

    protected static string $resource = RekapQrisResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rekap')
                ->label('Rekap periode baru')
                ->icon('heroicon-o-plus')
                ->modalHeading('Rekap periode baru')
                ->modalDescription('Rekap tidak bisa diubah. Bila salah ketik, koreksi Transaksi-nya di menu Transaksi.')
                ->visible(fn (): bool => Gate::allows('rekap', RekapQris::class))
                ->authorize(fn (): bool => Gate::allows('rekap', RekapQris::class))
                ->fillForm(function (): array {
                    $mulai = app(RekapQrisLayanan::class)->mulaiBerikutnya();
                    $kemarin = now('Asia/Jakarta')->toImmutable()->startOfDay()->subDay();
                    $danaDefault = Setting::get('qris.dana_rekap_id');
                    $danaOptions = RekapQrisLayanan::danaAktifOptions();

                    $danaId = is_numeric($danaDefault) && array_key_exists((int) $danaDefault, $danaOptions)
                        ? (int) $danaDefault
                        : null;

                    return [
                        'mulai' => $mulai?->format('Y-m-d'),
                        'sampai' => $mulai !== null && $mulai->greaterThan($kemarin)
                            ? null
                            : $kemarin->format('Y-m-d'),
                        'dana_id' => $danaId,
                    ];
                })
                ->schema([
                    DatePicker::make('mulai')
                        ->label('Mulai')
                        ->disabled(fn (): bool => app(RekapQrisLayanan::class)->mulaiBerikutnya() !== null)
                        ->dehydrated()
                        ->helperText(fn (): ?string => app(RekapQrisLayanan::class)->mulaiBerikutnya() !== null
                            ? 'Otomatis: sehari sesudah rekap terakhir.'
                            : null)
                        ->required(fn (): bool => app(RekapQrisLayanan::class)->mulaiBerikutnya() === null)
                        ->live(),
                    TextEntry::make('peringatan_mulai')
                        ->hiddenLabel()
                        ->state('Tanggal awal sudah lebih dari 7 hari lalu. Pastikan histori aplikasi merchant masih mencakup tanggal itu.')
                        ->color('warning')
                        ->visible(fn (Get $get): bool => self::mulaiLebihDariTujuhHariLalu($get('mulai'))),
                    DatePicker::make('sampai')
                        ->label('Sampai')
                        ->maxDate(fn (): string => now('Asia/Jakarta')->subDay()->format('Y-m-d'))
                        ->afterOrEqual('mulai')
                        ->required()
                        ->live(),
                    TextInput::make('total_aplikasi')
                        ->label('Total QRIS di aplikasi BYOND Merchant')
                        ->integer()
                        ->minValue(0)
                        ->maxValue(self::MAX_NOMINAL)
                        ->prefix('Rp')
                        ->required()
                        ->live(debounce: 300),
                    TextEntry::make('sudah_tercatat_web')
                        ->label('Sudah tercatat dari web')
                        ->state(fn (Get $get): string => self::formatTotalWeb($get)),
                    Repeater::make('baris_relawan')
                        ->label('Sumbangan pembangunan lewat relawan')
                        ->helperText('Salin baris berekor relawan dari histori aplikasi merchant.')
                        ->addActionLabel('Tambah baris relawan')
                        ->visible(fn (): bool => app(RelawanLayanan::class)->programAktif())
                        ->defaultItems(0)
                        ->columns(2)
                        ->live()
                        ->schema([
                            TextInput::make('nominal')
                                ->label('Nominal')
                                ->integer()
                                ->minValue(1)
                                ->maxValue(self::MAX_NOMINAL)
                                ->prefix('Rp')
                                ->required()
                                ->live(debounce: 300)
                                ->afterStateUpdated(function (mixed $state, mixed $old, Get $get, Set $set): void {
                                    if (! is_numeric($state)) {
                                        return;
                                    }

                                    // Bila relawan_id sudah diisi bersamaan (mis. saat override) dan nominal sebelumnya kosong, jangan timpa pilihan pengguna.
                                    if ($old === null && filled($get('relawan_id'))) {
                                        return;
                                    }

                                    $layanan = app(RelawanLayanan::class);
                                    $relawan = $layanan->cocokkanEkor((int) $state);

                                    if ($relawan !== null) {
                                        $set('relawan_id', $relawan->id);

                                        return;
                                    }

                                    $relawanLamaId = is_numeric($old) ? $layanan->cocokkanEkor((int) $old)?->id : null;
                                    if ($relawanLamaId !== null && (int) $get('relawan_id') === $relawanLamaId) {
                                        $set('relawan_id', null);
                                    }
                                }),
                            Select::make('relawan_id')
                                ->label('Relawan')
                                ->options(fn (): array => self::relawanAktifOptions())
                                ->searchable()
                                ->required(),
                        ]),
                    TextEntry::make('sisa_qris')
                        ->label('Sisa = QRIS poster/kotak')
                        ->state(fn (Get $get): string => self::formatSisa($get)),
                    Select::make('dana_id')
                        ->label('Dicatat ke Dana')
                        ->options(fn (): array => RekapQrisLayanan::danaAktifOptions())
                        ->searchable()
                        ->required(),
                ])
                ->action(function (array $data, Action $action): void {
                    $user = auth()->user();

                    if (! $user instanceof User) {
                        $action->halt();

                        return;
                    }

                    $barisRelawan = [];
                    if (is_array($data['baris_relawan'] ?? null)) {
                        foreach ($data['baris_relawan'] as $item) {
                            if (! is_array($item)) {
                                continue;
                            }

                            $barisRelawan[] = [
                                'nominal' => (int) ($item['nominal'] ?? 0),
                                'relawan_id' => (int) ($item['relawan_id'] ?? 0),
                            ];
                        }
                    }

                    try {
                        app(RekapQrisLayanan::class)->simpan(
                            filled($data['mulai'] ?? null) ? (string) $data['mulai'] : null,
                            (string) $data['sampai'],
                            (int) $data['total_aplikasi'],
                            (int) $data['dana_id'],
                            $user,
                            $barisRelawan,
                        );
                    } catch (DomainException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();

                        $action->halt();

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Rekap QRIS berhasil dicatat.')
                        ->send();
                }),
        ];
    }

    private static function mulaiLebihDariTujuhHariLalu(mixed $mulai): bool
    {
        $mulaiTanggal = RekapQrisLayanan::parseTanggal($mulai);
        if ($mulaiTanggal === null) {
            return false;
        }

        $batas = now('Asia/Jakarta')->toImmutable()->startOfDay()->subDays(7);

        return $mulaiTanggal->lessThan($batas);
    }

    private static function hitungTotalWebDariForm(Get $get): ?int
    {
        $mulai = RekapQrisLayanan::parseTanggal($get('mulai'));
        $sampai = RekapQrisLayanan::parseTanggal($get('sampai'));

        if ($mulai === null || $sampai === null || $sampai->lessThan($mulai)) {
            return null;
        }

        return app(RekapQrisLayanan::class)->totalWeb($mulai, $sampai);
    }

    private static function formatTotalWeb(Get $get): string
    {
        $totalWeb = self::hitungTotalWebDariForm($get);

        return $totalWeb !== null ? Rupiah::format($totalWeb) : '—';
    }

    private static function formatSisa(Get $get): string
    {
        $totalWeb = self::hitungTotalWebDariForm($get);
        $totalAplikasi = $get('total_aplikasi');

        if ($totalWeb === null || ! is_numeric($totalAplikasi)) {
            return '—';
        }

        $totalBarisRelawan = self::hitungTotalBarisRelawanDariForm($get);
        $sisa = (int) $totalAplikasi - $totalWeb - $totalBarisRelawan;
        if ($sisa < 0) {
            $kekurangan = Rupiah::format(abs($sisa));

            return $totalBarisRelawan > 0
                ? "Kurang dari sedekah web dan baris relawan ({$kekurangan})"
                : "Kurang dari sedekah web ({$kekurangan})";
        }

        return Rupiah::format($sisa);
    }

    private static function hitungTotalBarisRelawanDariForm(Get $get): int
    {
        if (! app(RelawanLayanan::class)->programAktif()) {
            return 0;
        }

        $baris = $get('baris_relawan');
        if (! is_array($baris)) {
            return 0;
        }

        $total = 0;
        foreach ($baris as $item) {
            if (! is_array($item)) {
                continue;
            }

            $nominal = $item['nominal'] ?? null;
            if (is_numeric($nominal) && (int) $nominal > 0) {
                $total += (int) $nominal;
            }
        }

        return $total;
    }

    /**
     * @return array<int, string>
     */
    private static function relawanAktifOptions(): array
    {
        return Relawan::query()
            ->with('user.jamaah')
            ->where('aktif', true)
            ->orderBy('nomor')
            ->get()
            ->mapWithKeys(fn (Relawan $relawan): array => [
                $relawan->id => "{$relawan->kode()} \u{2013} {$relawan->user->nama_lengkap}",
            ])
            ->all();
    }
}
