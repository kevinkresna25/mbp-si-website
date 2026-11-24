<?php

namespace App\Filament\Pages;

use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Livewire\Attributes\Computed;
use UnitEnum;

/**
 * @property-read Schema $form
 * @property-read CarbonImmutable $periodeTerpilih
 * @property-read array<string, mixed> $laporan
 * @property-read bool $sudahTutupBuku
 * @property-read string $cetakUrl
 */
class LaporanKeuangan extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?string $title = 'Laporan Keuangan';

    protected static ?string $slug = 'laporan-keuangan';

    protected string $view = 'filament.pages.laporan-keuangan';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->bisaLihatKeuangan();
    }

    public function mount(): void
    {
        $this->form->fill([
            'bulan' => now()->format('Y-m'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('bulan')
                    ->label('Bulan')
                    ->options(fn (): array => $this->bulanOptions())
                    ->selectablePlaceholder(false)
                    ->live()
                    ->required(),
            ])
            ->statePath('data');
    }

    public function updatedData(): void
    {
        unset($this->periodeTerpilih, $this->laporan, $this->sudahTutupBuku, $this->cetakUrl);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('cetak')
                ->label('Versi cetak')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->url(fn (): string => $this->cetakUrl, shouldOpenInNewTab: true),
        ];
    }

    #[Computed]
    public function periodeTerpilih(): CarbonImmutable
    {
        $nilai = $this->data['bulan'] ?? null;
        $timezone = config('app.timezone');

        if (is_string($nilai) && preg_match('/^(\d{4})-(\d{2})$/', $nilai, $cocok) === 1) {
            $tahun = (int) $cocok[1];
            $bulan = (int) $cocok[2];

            if ($tahun >= 1 && $tahun <= 9999 && $bulan >= 1 && $bulan <= 12) {
                return CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, $timezone)->startOfMonth();
            }
        }

        return now()->toImmutable()->startOfMonth();
    }

    /**
     * @return array{
     *     periode: string,
     *     dana: list<array{
     *         id: int,
     *         nama: string,
     *         saldo_awal_bulan: int,
     *         saldo_awal_peralihan: int,
     *         pemasukan: list<array{kategori: string, jumlah: int}>,
     *         total_pemasukan: int,
     *         pengeluaran: list<array{kategori: string, jumlah: int}>,
     *         total_pengeluaran: int,
     *         pindah_dana_masuk: int,
     *         pindah_dana_keluar: int,
     *         saldo_akhir_bulan: int,
     *     }>,
     *     rekening: list<array{dana: string, rekening: string, saldo: int}>,
     * }
     */
    #[Computed]
    public function laporan(): array
    {
        $periode = $this->periodeTerpilih;

        return LaporanBulanan::buat($periode->year, $periode->month);
    }

    #[Computed]
    public function sudahTutupBuku(): bool
    {
        return app(Keuangan::class)->bulanSudahDitutup($this->periodeTerpilih);
    }

    #[Computed]
    public function cetakUrl(): string
    {
        $periode = $this->periodeTerpilih;

        return route('keuangan.cetak', [
            'tahun' => $periode->year,
            'bulan' => $periode->month,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function bulanOptions(): array
    {
        $timezone = config('app.timezone');
        $kumpulan = [];

        $sekarang = now()->toImmutable()->startOfMonth();
        $kumpulan[$sekarang->format('Y-m')] = $sekarang->locale('id')->translatedFormat('F Y');

        $tanggals = Transaksi::query()
            ->select('tanggal')
            ->distinct()
            ->orderByDesc('tanggal')
            ->pluck('tanggal');

        foreach ($tanggals as $tanggal) {
            if (! $tanggal instanceof CarbonInterface) {
                continue;
            }

            $awal = CarbonImmutable::create($tanggal->year, $tanggal->month, 1, 0, 0, 0, $timezone);
            $kumpulan[$awal->format('Y-m')] ??= $awal->locale('id')->translatedFormat('F Y');
        }

        $tutupBukus = TutupBuku::query()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get(['tahun', 'bulan']);

        foreach ($tutupBukus as $item) {
            $awal = CarbonImmutable::create($item->tahun, $item->bulan, 1, 0, 0, 0, $timezone);
            $kumpulan[$awal->format('Y-m')] ??= $awal->locale('id')->translatedFormat('F Y');
        }

        krsort($kumpulan);

        return $kumpulan;
    }
}
