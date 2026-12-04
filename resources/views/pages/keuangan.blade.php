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
     * @return array{saldo: int, masuk: int, keluar: int, selisih: int}
     */
    #[Computed]
    public function ringkasan(): array
    {
        $laporan = $this->laporanTerpilih;

        if ($laporan === null) {
            return [
                'saldo' => 0,
                'masuk' => 0,
                'keluar' => 0,
                'selisih' => 0,
            ];
        }

        $saldo = (int) array_sum(array_column($laporan['dana'], 'saldo_akhir_bulan'));
        $masuk = (int) array_sum(array_column($laporan['dana'], 'total_pemasukan'));
        $keluar = (int) array_sum(array_column($laporan['dana'], 'total_pengeluaran'));

        return [
            'saldo' => $saldo,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'selisih' => $masuk - $keluar,
        ];
    }

    /**
     * @return list<array{kategori: string, dana: string, jumlah: int}>
     */
    #[Computed]
    public function dipakaiUntuk(): array
    {
        $laporan = $this->laporanTerpilih;

        if ($laporan === null) {
            return [];
        }

        $daftar = [];

        foreach ($laporan['dana'] as $dana) {
            foreach ($dana['pengeluaran'] as $item) {
                $daftar[] = [
                    'kategori' => $item['kategori'],
                    'dana' => $dana['nama'],
                    'jumlah' => $item['jumlah'],
                ];
            }
        }

        usort($daftar, static fn (array $a, array $b): int => $b['jumlah'] <=> $a['jumlah']);

        return $daftar;
    }

    /**
     * @return list<array{
     *     id: int,
     *     nama: string,
     *     saldo_awal_bulan: int,
     *     saldo_awal_peralihan: int,
     *     pemasukan: list<array{kategori: string, jumlah: int}>,
     *     total_pemasukan: int,
     *     pengeluaran: list<array{kategori: string, jumlah: int}>,
     *     total_pengeluaran: int,
     *     pindah_dana_masuk: int,
     *     pindah_dana_keluar: int,
     *     saldo_akhir_bulan: int,
     *     bergerak: bool,
     *     terbuka: bool,
     *     catatan: string,
     * }>
     */
    #[Computed]
    public function danaRinci(): array
    {
        $laporan = $this->laporanTerpilih;

        if ($laporan === null) {
            return [];
        }

        $sudahAdaTerbuka = false;
        $hasil = [];

        foreach ($laporan['dana'] as $dana) {
            $pemasukan = $dana['pemasukan'];
            usort($pemasukan, static fn (array $a, array $b): int => $b['jumlah'] <=> $a['jumlah']);

            $pengeluaran = $dana['pengeluaran'];
            usort($pengeluaran, static fn (array $a, array $b): int => $b['jumlah'] <=> $a['jumlah']);

            $bergerak = $dana['total_pemasukan'] !== 0
                || $dana['total_pengeluaran'] !== 0
                || $dana['pindah_dana_masuk'] !== 0
                || $dana['pindah_dana_keluar'] !== 0
                || $dana['saldo_awal_peralihan'] !== 0;

            $terbuka = $bergerak && ! $sudahAdaTerbuka;

            if ($terbuka) {
                $sudahAdaTerbuka = true;
            }

            $bagianCatatan = [];

            if ($dana['saldo_awal_bulan'] !== 0 || $dana['saldo_awal_peralihan'] === 0) {
                $bagianCatatan[] = 'Saldo awal bulan '.Rupiah::format($dana['saldo_awal_bulan']).'.';
            }

            if ($dana['saldo_awal_peralihan'] !== 0) {
                $bagianCatatan[] = 'Saldo dari catatan lama '.Rupiah::format($dana['saldo_awal_peralihan']).'.';
            }

            if ($dana['pindah_dana_masuk'] !== 0) {
                $bagianCatatan[] = 'Pindahan dari dana lain '.Rupiah::format($dana['pindah_dana_masuk']).'.';
            }

            if ($dana['pindah_dana_keluar'] !== 0) {
                $bagianCatatan[] = 'Dipindah ke dana lain '.Rupiah::format($dana['pindah_dana_keluar']).'.';
            }

            $hasil[] = [
                ...$dana,
                'pemasukan' => $pemasukan,
                'pengeluaran' => $pengeluaran,
                'bergerak' => $bergerak,
                'terbuka' => $terbuka,
                'catatan' => implode(' ', $bagianCatatan),
            ];
        }

        return $hasil;
    }

    /**
     * @return array{tahun: int, bulan: int, kunci: string, label: string}|null
     */
    #[Computed]
    public function bulanSebelum(): ?array
    {
        $kunciAktif = $this->periodeTerpilih?->format('Y-m');

        if ($kunciAktif === null) {
            return null;
        }

        $daftar = $this->daftarBulanDitutup->values();
        $indeks = $daftar->search(static fn (array $item): bool => $item['kunci'] === $kunciAktif);

        if ($indeks === false) {
            return null;
        }

        return $daftar->get($indeks + 1);
    }

    /**
     * @return array{tahun: int, bulan: int, kunci: string, label: string}|null
     */
    #[Computed]
    public function bulanSesudah(): ?array
    {
        $kunciAktif = $this->periodeTerpilih?->format('Y-m');

        if ($kunciAktif === null) {
            return null;
        }

        $daftar = $this->daftarBulanDitutup->values();
        $indeks = $daftar->search(static fn (array $item): bool => $item['kunci'] === $kunciAktif);

        if ($indeks === false || $indeks === 0) {
            return null;
        }

        return $daftar->get($indeks - 1);
    }

    /**
     * @return list<array{tahun: int, kunci: string}>
     */
    #[Computed]
    public function daftarTahun(): array
    {
        return $this->daftarBulanDitutup
            ->unique('tahun')
            ->map(static fn (array $item): array => [
                'tahun' => $item['tahun'],
                'kunci' => $item['kunci'],
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{kunci: string, nama: string}>
     */
    #[Computed]
    public function bulanDiTahun(): array
    {
        $periode = $this->periodeTerpilih;

        if ($periode === null) {
            return [];
        }

        $timezone = config('app.timezone');

        return $this->daftarBulanDitutup
            ->where('tahun', $periode->year)
            ->sortBy('bulan')
            ->map(static fn (array $item): array => [
                'kunci' => $item['kunci'],
                'nama' => CarbonImmutable::create($item['tahun'], $item['bulan'], 1, 0, 0, 0, $timezone)
                    ->locale('id')
                    ->translatedFormat('F'),
            ])
            ->values()
            ->all();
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
};
?>

<div class="keuangan">
    <div class="keuangan-judul">
        <h1>Laporan Keuangan</h1>
        <p>Laporan tiap bulan sesudah Tutup Buku; angkanya dikunci, koreksi dicatat di bulan berikutnya.</p>
    </div>

    @if ($this->laporanTerpilih === null)
        <p class="keuangan-kosong">Laporan pertama tampil sesudah Bendahara menutup buku bulan pertama.</p>
    @else
        @php
            $laporan = $this->laporanTerpilih;
            $ringkasan = $this->ringkasan;
            $bulanSebelum = $this->bulanSebelum;
            $bulanSesudah = $this->bulanSesudah;
            $tahunTerpilih = $this->periodeTerpilih->year;
            $kunciAktif = $this->periodeTerpilih->format('Y-m');
            $daftarTahun = $this->daftarTahun;
        @endphp

        <div class="keuangan-susun">
            <div class="keuangan-utama">
                <nav class="keuangan-pilih" aria-label="Pilih bulan laporan">
                    @if ($bulanSebelum !== null)
                        <a
                            class="keuangan-panah"
                            href="{{ route('keuangan', ['bulan' => $bulanSebelum['kunci']]) }}"
                            wire:navigate
                            aria-label="Bulan sebelumnya: {{ $bulanSebelum['label'] }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <path d="M15 6l-6 6 6 6" />
                            </svg>
                        </a>
                    @else
                        <span class="keuangan-panah" aria-hidden="true"></span>
                    @endif

                    <p>{{ $laporan['periode'] }}</p>

                    @if ($bulanSesudah !== null)
                        <a
                            class="keuangan-panah"
                            href="{{ route('keuangan', ['bulan' => $bulanSesudah['kunci']]) }}"
                            wire:navigate
                            aria-label="Bulan berikutnya: {{ $bulanSesudah['label'] }}"
                        >
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                <path d="M9 6l6 6-6 6" />
                            </svg>
                        </a>
                    @else
                        <span class="keuangan-panah" aria-hidden="true"></span>
                    @endif
                </nav>

                <section class="keuangan-inti" aria-label="Ringkasan {{ $laporan['periode'] }}">
                    <h2>
                        Uang masjid di akhir bulan
                        <span class="keuangan-rp">{{ Rupiah::format($ringkasan['saldo']) }}</span>
                    </h2>

                    <p class="keuangan-ubah">
                        @if ($ringkasan['selisih'] > 0)
                            Bulan ini <b>bertambah {{ Rupiah::format($ringkasan['selisih']) }}</b>.
                        @elseif ($ringkasan['selisih'] < 0)
                            Bulan ini <b>berkurang {{ Rupiah::format(abs($ringkasan['selisih'])) }}</b>.
                        @else
                            Bulan ini <b>tetap</b>.
                        @endif
                    </p>

                    <dl class="keuangan-dua">
                        <div class="keuangan-baris">
                            <dt>Masuk</dt>
                            <dd class="keuangan-rp">{{ Rupiah::format($ringkasan['masuk']) }}</dd>
                        </div>
                        <div class="keuangan-baris">
                            <dt>Keluar</dt>
                            <dd class="keuangan-rp">{{ Rupiah::format($ringkasan['keluar']) }}</dd>
                        </div>
                    </dl>
                </section>

                <section class="keuangan-bagian" aria-labelledby="keuangan-pakai">
                    <h2 id="keuangan-pakai">Dipakai untuk</h2>

                    @if ($this->dipakaiUntuk === [])
                        <p>Tidak ada pengeluaran bulan ini.</p>
                    @else
                        <ul>
                            @foreach ($this->dipakaiUntuk as $item)
                                <li class="keuangan-baris">
                                    <span>{{ $item['kategori'] }}<small>{{ $item['dana'] }}</small></span>
                                    <span class="keuangan-rp">{{ Rupiah::format($item['jumlah']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="keuangan-bagian" aria-labelledby="keuangan-dana">
                    <h2 id="keuangan-dana">Uang per dana</h2>

                    @foreach ($this->danaRinci as $dana)
                        @if ($dana['bergerak'])
                            <details wire:key="dana-{{ $dana['id'] }}" class="keuangan-dana" @if ($dana['terbuka']) open @endif>
                                <summary>
                                    <b>{{ $dana['nama'] }}</b>
                                    <span class="keuangan-rp">{{ Rupiah::format($dana['saldo_akhir_bulan']) }}</span>
                                    <span class="keuangan-buka">
                                        <span class="keuangan-t-buka">Lihat rincian</span>
                                        <span class="keuangan-t-tutup">Tutup rincian</span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                            <path d="M6 9l6 6 6-6" />
                                        </svg>
                                    </span>
                                </summary>
                                <div class="keuangan-dana-isi">
                                    <h3>Masuk {{ Rupiah::format($dana['total_pemasukan']) }}</h3>
                                    <ul>
                                        @forelse ($dana['pemasukan'] as $item)
                                            <li class="keuangan-baris">
                                                <span>{{ $item['kategori'] }}</span>
                                                <span class="keuangan-rp">{{ Rupiah::format($item['jumlah']) }}</span>
                                            </li>
                                        @empty
                                            <li class="keuangan-baris">
                                                <span>Tidak ada pemasukan.</span>
                                            </li>
                                        @endforelse
                                    </ul>

                                    <h3>Keluar {{ Rupiah::format($dana['total_pengeluaran']) }}</h3>
                                    <ul>
                                        @forelse ($dana['pengeluaran'] as $item)
                                            <li class="keuangan-baris">
                                                <span>{{ $item['kategori'] }}</span>
                                                <span class="keuangan-rp">{{ Rupiah::format($item['jumlah']) }}</span>
                                            </li>
                                        @empty
                                            <li class="keuangan-baris">
                                                <span>Tidak ada pengeluaran.</span>
                                            </li>
                                        @endforelse
                                    </ul>

                                    <p class="keuangan-catat">{{ $dana['catatan'] }}</p>
                                </div>
                            </details>
                        @else
                            <div wire:key="dana-{{ $dana['id'] }}" class="keuangan-dana keuangan-diam">
                                <b>{{ $dana['nama'] }}</b>
                                <span class="keuangan-rp">{{ Rupiah::format($dana['saldo_akhir_bulan']) }}</span>
                                <p>Tidak ada transaksi bulan ini.</p>
                            </div>
                        @endif
                    @endforeach
                </section>
            </div>

            <section class="keuangan-bagian keuangan-lain" aria-labelledby="keuangan-lain-judul">
                <h2 id="keuangan-lain-judul">Laporan bulan lain</h2>

                @if (count($daftarTahun) > 1)
                    <p class="keuangan-tahun">Tahun</p>
                    <nav class="keuangan-kotak keuangan-kotak-tahun" aria-label="Pilih tahun">
                        @foreach ($daftarTahun as $item)
                            <a
                                wire:key="tahun-{{ $item['tahun'] }}"
                                href="{{ route('keuangan', ['bulan' => $item['kunci']]) }}"
                                wire:navigate
                                @if ($item['tahun'] === $tahunTerpilih) aria-current="true" @endif
                            >{{ $item['tahun'] }}</a>
                        @endforeach
                    </nav>
                @endif

                <p class="keuangan-tahun">Bulan di tahun {{ $tahunTerpilih }}</p>
                <nav class="keuangan-kotak" aria-label="Bulan tahun {{ $tahunTerpilih }}">
                    @foreach ($this->bulanDiTahun as $item)
                        <a
                            wire:key="bulan-{{ $item['kunci'] }}"
                            href="{{ route('keuangan', ['bulan' => $item['kunci']]) }}"
                            wire:navigate
                            @if ($item['kunci'] === $kunciAktif) aria-current="page" @endif
                        >{{ $item['nama'] }}</a>
                    @endforeach
                </nav>
            </section>
        </div>
    @endif
</div>
