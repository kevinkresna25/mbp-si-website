<?php

use App\Models\TutupBuku;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Keuangan')] class extends Component
{
    public string $bulanKunci = '';

    /**
     * @var array<string, array{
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
     * }>
     */
    private array $cacheLaporan = [];

    public function mount(): void
    {
        $terakhir = $this->bulanTerakhirDitutup;

        if ($terakhir === null) {
            $this->bulanKunci = '';

            return;
        }

        $query = request()->query('bulan');

        if (is_string($query) && $this->daftarBulanDitutup->contains('kunci', $query)) {
            $this->bulanKunci = $query;

            return;
        }

        $this->bulanKunci = $terakhir->format('Y-m');
    }

    #[Computed]
    public function bulanTerakhirDitutup(): ?CarbonImmutable
    {
        return app(Keuangan::class)->bulanTerakhirDitutup();
    }

    #[Computed]
    public function namaBulanTerakhirDitutup(): string
    {
        return $this->bulanTerakhirDitutup?->locale('id')->translatedFormat('F Y') ?? '';
    }

    /**
     * @return Collection<int, array{tahun: int, bulan: int, kunci: string, label: string}>
     */
    #[Computed]
    public function daftarBulanDitutup(): Collection
    {
        $timezone = config('app.timezone');

        return TutupBuku::query()
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get(['tahun', 'bulan'])
            ->map(function (TutupBuku $item) use ($timezone): array {
                $awal = CarbonImmutable::create($item->tahun, $item->bulan, 1, 0, 0, 0, $timezone);

                return [
                    'tahun' => $item->tahun,
                    'bulan' => $item->bulan,
                    'kunci' => sprintf('%04d-%02d', $item->tahun, $item->bulan),
                    'label' => $awal->locale('id')->translatedFormat('F Y'),
                ];
            });
    }

    #[Computed]
    public function periodeTerpilih(): ?CarbonImmutable
    {
        if ($this->bulanKunci === '') {
            return null;
        }

        $cocok = $this->daftarBulanDitutup->firstWhere('kunci', $this->bulanKunci);

        if ($cocok === null) {
            return $this->bulanTerakhirDitutup;
        }

        return CarbonImmutable::create($cocok['tahun'], $cocok['bulan'], 1, 0, 0, 0, config('app.timezone'));
    }

    /**
     * @return list<array{id: int, nama: string, saldo_akhir_bulan: int}>
     */
    #[Computed]
    public function saldoAkhirPerDana(): array
    {
        $terakhir = $this->bulanTerakhirDitutup;

        if ($terakhir === null) {
            return [];
        }

        $laporan = $this->laporanBulan($terakhir->year, $terakhir->month);

        return array_map(
            static fn (array $dana): array => [
                'id' => $dana['id'],
                'nama' => $dana['nama'],
                'saldo_akhir_bulan' => $dana['saldo_akhir_bulan'],
            ],
            $laporan['dana'],
        );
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
     * }|null
     */
    #[Computed]
    public function laporanTerpilih(): ?array
    {
        $periode = $this->periodeTerpilih;

        if ($periode === null) {
            return null;
        }

        return $this->laporanBulan($periode->year, $periode->month);
    }

    /**
     * @return array{
     *     tahun: int,
     *     bulan: list<array{
     *         nama: string,
     *         ditutup: bool,
     *         pemasukan: int|null,
     *         pengeluaran: int|null,
     *         persen_pemasukan: string,
     *         persen_pengeluaran: string,
     *     }>,
     * }
     */
    #[Computed]
    public function grafikTahunan(): array
    {
        $periode = $this->periodeTerpilih;

        if ($periode === null) {
            return [
                'tahun' => 0,
                'bulan' => [],
            ];
        }

        $tahun = $periode->year;
        $timezone = config('app.timezone');
        $ditutupDiTahun = $this->daftarBulanDitutup
            ->where('tahun', $tahun)
            ->keyBy('bulan');

        $mentah = [];
        $maksimum = 0;

        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $namaBulan = CarbonImmutable::create($tahun, $bulan, 1, 0, 0, 0, $timezone)
                ->locale('id')
                ->translatedFormat('F');

            if ($ditutupDiTahun->has($bulan)) {
                $laporan = $this->laporanBulan($tahun, $bulan);
                $pemasukan = array_sum(array_column($laporan['dana'], 'total_pemasukan'));
                $pengeluaran = array_sum(array_column($laporan['dana'], 'total_pengeluaran'));

                $maksimum = max($maksimum, $pemasukan, $pengeluaran);

                $mentah[] = [
                    'nama' => $namaBulan,
                    'ditutup' => true,
                    'pemasukan' => $pemasukan,
                    'pengeluaran' => $pengeluaran,
                ];
            } else {
                $mentah[] = [
                    'nama' => $namaBulan,
                    'ditutup' => false,
                    'pemasukan' => null,
                    'pengeluaran' => null,
                ];
            }
        }

        $baris = array_map(
            static fn (array $item): array => [
                'nama' => $item['nama'],
                'ditutup' => $item['ditutup'],
                'pemasukan' => $item['pemasukan'],
                'pengeluaran' => $item['pengeluaran'],
                'persen_pemasukan' => $item['ditutup']
                    ? self::persenBatang($item['pemasukan'] ?? 0, $maksimum)
                    : '0',
                'persen_pengeluaran' => $item['ditutup']
                    ? self::persenBatang($item['pengeluaran'] ?? 0, $maksimum)
                    : '0',
            ],
            $mentah,
        );

        return [
            'tahun' => $tahun,
            'bulan' => $baris,
        ];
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
     * }
     */
    private function laporanBulan(int $tahun, int $bulan): array
    {
        $kunci = sprintf('%04d-%02d', $tahun, $bulan);

        if (! isset($this->cacheLaporan[$kunci])) {
            $hasil = LaporanBulanan::buat($tahun, $bulan);

            // Halaman publik tidak memuat rincian Rekening.
            $this->cacheLaporan[$kunci] = [
                'periode' => $hasil['periode'],
                'dana' => $hasil['dana'],
            ];
        }

        return $this->cacheLaporan[$kunci];
    }

    private static function persenBatang(int $nilai, int $maksimum): string
    {
        if ($maksimum <= 0 || $nilai <= 0) {
            return '0';
        }

        $persen = min(100.0, ($nilai / $maksimum) * 100);
        $formatted = number_format($persen, 1, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }
};
?>

<div class="space-y-8">
    <header class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            Laporan Keuangan
        </h1>
        <p class="text-sm text-neutral-600">
            Ringkasan keuangan {{ config('masjid.nama') }} berdasarkan bulan yang sudah Tutup Buku. Angka bulan yang sudah Tutup Buku dikunci dan tidak berubah lagi; koreksi dicatat di bulan berikutnya.
        </p>
    </header>

    @if ($this->laporanTerpilih === null)
        <section class="rounded-lg border border-neutral-200 bg-neutral-50 p-6">
            <p class="text-sm text-neutral-700">Laporan keuangan belum tersedia.</p>
        </section>
    @else
        <section aria-labelledby="saldo-dana-heading" class="space-y-4">
            <div>
                <h2 id="saldo-dana-heading" class="text-lg font-semibold text-neutral-900">
                    Saldo per Dana
                </h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Posisi akhir {{ $this->namaBulanTerakhirDitutup }} (bulan terakhir Tutup Buku).
                </p>
            </div>

            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($this->saldoAkhirPerDana as $dana)
                    <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-3">
                        <dt class="text-xs font-medium text-neutral-600">{{ $dana['nama'] }}</dt>
                        <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-900">
                            {{ Rupiah::format($dana['saldo_akhir_bulan']) }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        </section>

        <section aria-labelledby="pilih-bulan-heading" class="space-y-3">
            <h2 id="pilih-bulan-heading" class="text-lg font-semibold text-neutral-900">
                Pilih Bulan Laporan
            </h2>

            <nav aria-label="Pilih bulan laporan">
                <ul class="flex flex-wrap gap-2">
                    @foreach ($this->daftarBulanDitutup as $opsi)
                        @php
                            $terpilih = $opsi['kunci'] === $this->bulanKunci;
                        @endphp
                        <li>
                            <a
                                href="{{ route('keuangan', ['bulan' => $opsi['kunci']]) }}"
                                wire:navigate
                                @if ($terpilih) aria-current="true" @endif
                                @class([
                                    'inline-flex rounded-md border px-3 py-1.5 text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                                    'border-neutral-900 bg-neutral-900 text-white' => $terpilih,
                                    'border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-50 hover:text-neutral-900' => ! $terpilih,
                                ])
                            >
                                {{ $opsi['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        </section>

        <section aria-labelledby="ringkasan-bulanan-heading" class="space-y-4">
            <h2 id="ringkasan-bulanan-heading" class="text-lg font-semibold text-neutral-900">
                Ringkasan Bulan {{ $this->laporanTerpilih['periode'] }}
            </h2>

            <div class="space-y-6">
                @foreach ($this->laporanTerpilih['dana'] as $dana)
                    <article aria-labelledby="dana-{{ $dana['id'] }}-heading" class="rounded-lg border border-neutral-200 p-4 sm:p-5">
                        <h3 id="dana-{{ $dana['id'] }}-heading" class="text-base font-semibold text-neutral-900">
                            {{ $dana['nama'] }}
                        </h3>

                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                                <caption class="pb-2 text-left text-xs text-neutral-600">
                                    Ringkasan pemasukan dan pengeluaran {{ $dana['nama'] }} bulan {{ $this->laporanTerpilih['periode'] }}.
                                </caption>
                                <thead class="bg-neutral-50">
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left font-medium text-neutral-700">Uraian</th>
                                        <th scope="col" class="px-3 py-2 text-right font-medium text-neutral-700">Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-neutral-200 bg-white">
                                    <tr>
                                        <th scope="row" class="px-3 py-2 text-left font-normal text-neutral-700">Saldo Awal Bulan</th>
                                        <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                            {{ Rupiah::format($dana['saldo_awal_bulan']) }}
                                        </td>
                                    </tr>

                                    @if ($dana['saldo_awal_peralihan'] !== 0)
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-normal text-neutral-700">Saldo Awal Peralihan</th>
                                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                                {{ Rupiah::format($dana['saldo_awal_peralihan']) }}
                                            </td>
                                        </tr>
                                    @endif

                                    <tr class="bg-neutral-50">
                                        <th scope="colgroup" colspan="2" class="px-3 py-2 text-left font-semibold text-neutral-900">Pemasukan</th>
                                    </tr>
                                    @forelse ($dana['pemasukan'] as $item)
                                        <tr>
                                            <th scope="row" class="py-2 pl-6 pr-3 text-left font-normal text-neutral-700">{{ $item['kategori'] }}</th>
                                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                                {{ Rupiah::format($item['jumlah']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="py-2 pl-6 pr-3 italic text-neutral-500">Tidak ada pemasukan.</td>
                                        </tr>
                                    @endforelse
                                    <tr class="bg-neutral-50/60">
                                        <th scope="row" class="px-3 py-2 text-left font-semibold text-neutral-900">Total Pemasukan</th>
                                        <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-neutral-900">
                                            {{ Rupiah::format($dana['total_pemasukan']) }}
                                        </td>
                                    </tr>

                                    <tr class="bg-neutral-50">
                                        <th scope="colgroup" colspan="2" class="px-3 py-2 text-left font-semibold text-neutral-900">Pengeluaran</th>
                                    </tr>
                                    @forelse ($dana['pengeluaran'] as $item)
                                        <tr>
                                            <th scope="row" class="py-2 pl-6 pr-3 text-left font-normal text-neutral-700">{{ $item['kategori'] }}</th>
                                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                                {{ Rupiah::format($item['jumlah']) }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="py-2 pl-6 pr-3 italic text-neutral-500">Tidak ada pengeluaran.</td>
                                        </tr>
                                    @endforelse
                                    <tr class="bg-neutral-50/60">
                                        <th scope="row" class="px-3 py-2 text-left font-semibold text-neutral-900">Total Pengeluaran</th>
                                        <td class="whitespace-nowrap px-3 py-2 text-right font-semibold tabular-nums text-neutral-900">
                                            {{ Rupiah::format($dana['total_pengeluaran']) }}
                                        </td>
                                    </tr>

                                    @if ($dana['pindah_dana_masuk'] !== 0)
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-normal text-neutral-700">Pindah Dana Masuk</th>
                                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                                {{ Rupiah::format($dana['pindah_dana_masuk']) }}
                                            </td>
                                        </tr>
                                    @endif

                                    @if ($dana['pindah_dana_keluar'] !== 0)
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left font-normal text-neutral-700">Pindah Dana Keluar</th>
                                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                                {{ Rupiah::format($dana['pindah_dana_keluar']) }}
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                                <tfoot class="border-t-2 border-neutral-300 bg-neutral-50">
                                    <tr>
                                        <th scope="row" class="px-3 py-2.5 text-left font-semibold text-neutral-900">Saldo Akhir Bulan</th>
                                        <td class="whitespace-nowrap px-3 py-2.5 text-right font-semibold tabular-nums text-neutral-900">
                                            {{ Rupiah::format($dana['saldo_akhir_bulan']) }}
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="grafik-tahunan-heading" class="space-y-4">
            <div>
                <h2 id="grafik-tahunan-heading" class="text-lg font-semibold text-neutral-900">
                    Grafik Pemasukan dan Pengeluaran Tahun {{ $this->grafikTahunan['tahun'] }}
                </h2>
                <p class="mt-1 text-sm text-neutral-600">
                    Total semua Dana per bulan yang sudah Tutup Buku (tidak termasuk Saldo Awal peralihan, Transfer, dan Pindah Dana).
                </p>
            </div>

            <div class="rounded-lg border border-neutral-200 p-4 sm:p-5" aria-hidden="true">
                <div class="mb-4 flex flex-wrap items-center gap-4 text-xs text-neutral-700">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-3 w-3 rounded-xs bg-emerald-600"></span>
                        Pemasukan
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="inline-block h-3 w-3 rounded-xs bg-neutral-700"></span>
                        Pengeluaran
                    </span>
                </div>

                <div class="space-y-3">
                    @foreach ($this->grafikTahunan['bulan'] as $baris)
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-[7rem_1fr] sm:items-center sm:gap-3">
                            <div class="text-xs font-medium text-neutral-700">{{ $baris['nama'] }}</div>

                            @if ($baris['ditutup'])
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-neutral-100">
                                            <div
                                                class="h-full rounded-full bg-emerald-600"
                                                style="width: {{ $baris['persen_pemasukan'] }}%"
                                            ></div>
                                        </div>
                                        <span class="w-28 text-right text-xs tabular-nums text-neutral-700">
                                            {{ Rupiah::format($baris['pemasukan']) }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-neutral-100">
                                            <div
                                                class="h-full rounded-full bg-neutral-700"
                                                style="width: {{ $baris['persen_pengeluaran'] }}%"
                                            ></div>
                                        </div>
                                        <span class="w-28 text-right text-xs tabular-nums text-neutral-700">
                                            {{ Rupiah::format($baris['pengeluaran']) }}
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="text-xs italic text-neutral-500">Belum Tutup Buku</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="overflow-x-auto rounded-lg border border-neutral-200">
                <table class="min-w-full divide-y divide-neutral-200 text-sm">
                    <caption class="caption-top border-b border-neutral-200 bg-neutral-50 px-4 py-2.5 text-left text-xs text-neutral-600">
                        Ringkasan pemasukan dan pengeluaran bulanan tahun {{ $this->grafikTahunan['tahun'] }} (hanya bulan yang sudah Tutup Buku).
                    </caption>
                    <thead class="bg-neutral-50">
                        <tr>
                            <th scope="col" class="px-3 py-2 text-left font-medium text-neutral-700">Bulan</th>
                            <th scope="col" class="px-3 py-2 text-right font-medium text-neutral-700">Pemasukan</th>
                            <th scope="col" class="px-3 py-2 text-right font-medium text-neutral-700">Pengeluaran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 bg-white">
                        @foreach ($this->grafikTahunan['bulan'] as $baris)
                            <tr>
                                <th scope="row" class="whitespace-nowrap px-3 py-2 text-left font-medium text-neutral-900">
                                    {{ $baris['nama'] }}
                                </th>
                                @if ($baris['ditutup'])
                                    <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                        {{ Rupiah::format($baris['pemasukan']) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums text-neutral-900">
                                        {{ Rupiah::format($baris['pengeluaran']) }}
                                    </td>
                                @else
                                    <td colspan="2" class="px-3 py-2 text-right italic text-neutral-500">
                                        Belum Tutup Buku
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
