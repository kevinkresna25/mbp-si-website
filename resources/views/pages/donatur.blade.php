<?php

use App\Enums\PeriodeDonatur;
use App\Support\Qris\DaftarDonatur;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Donatur')] class extends Component
{
    private const int PER_HALAMAN = 20;

    #[Url]
    public string $tab = 'terbaru';

    #[Url]
    public string $periode = 'bulan';

    #[Url]
    public string $bulan = '';

    #[Url]
    public int|string $halaman = 1;

    #[Computed]
    public function kini(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    #[Computed]
    public function semua(): bool
    {
        return $this->periode === 'semua';
    }

    #[Computed]
    public function bulanBerjalan(): CarbonImmutable
    {
        return $this->kini->startOfMonth()->startOfDay();
    }

    #[Computed]
    public function bulanPertama(): ?CarbonImmutable
    {
        return DaftarDonatur::bulanPertama();
    }

    #[Computed]
    public function bulanAwal(): CarbonImmutable
    {
        return $this->bulanPertama ?? $this->bulanBerjalan;
    }

    #[Computed]
    public function bulanTerpilih(): CarbonImmutable
    {
        $berjalan = $this->bulanBerjalan;

        if (! is_string($this->bulan) || preg_match('/^(\d{4})-(\d{2})\z/', $this->bulan, $cocok) !== 1) {
            return $berjalan;
        }

        $tahun = (int) $cocok[1];
        $nomorBulan = (int) $cocok[2];

        if ($nomorBulan < 1 || $nomorBulan > 12 || ! checkdate($nomorBulan, 1, $tahun)) {
            return $berjalan;
        }

        $diminta = CarbonImmutable::create($tahun, $nomorBulan, 1, 0, 0, 0, 'Asia/Jakarta');

        if ($diminta->lt($this->bulanAwal) || $diminta->gt($berjalan)) {
            return $berjalan;
        }

        return $diminta;
    }

    #[Computed]
    public function bulanSebelum(): ?string
    {
        $sebelum = $this->bulanTerpilih->subMonth();

        return $sebelum->lt($this->bulanAwal) ? null : $sebelum->format('Y-m');
    }

    #[Computed]
    public function bulanSesudah(): ?string
    {
        $sesudah = $this->bulanTerpilih->addMonth();

        return $sesudah->gt($this->bulanBerjalan) ? null : $sesudah->format('Y-m');
    }

    #[Computed]
    public function periodeData(): PeriodeDonatur
    {
        return $this->semua ? PeriodeDonatur::Semua : PeriodeDonatur::Bulan;
    }

    #[Computed]
    public function kiniData(): CarbonImmutable
    {
        return $this->semua ? $this->kini : $this->bulanTerpilih;
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function tabSah(): array
    {
        return $this->semua ? ['terbesar', 'rutin'] : ['terbaru', 'terbesar', 'rutin'];
    }

    #[Computed]
    public function tabTerpilih(): string
    {
        return in_array($this->tab, $this->tabSah, true) ? $this->tab : $this->tabSah[0];
    }

    /**
     * @return array{total: int, donatur: int}
     */
    #[Computed]
    public function ringkasan(): array
    {
        return DaftarDonatur::ringkasan($this->periodeData, $this->kiniData);
    }

    /**
     * @return array{jumlah: int, total: int}
     */
    #[Computed]
    public function hambaAllah(): array
    {
        return DaftarDonatur::hambaAllah($this->periodeData, $this->kiniData);
    }

    /**
     * @return array{baris: list<array<string, mixed>>, halaman: int, jumlahHalaman: int}
     */
    public function panel(string $id): array
    {
        $diminta = $id === $this->tabTerpilih ? $this->halamanDiminta() : 1;

        if ($id === 'terbaru') {
            $jumlah = DaftarDonatur::jumlahSedekah($this->periodeData, $this->kiniData);
            $jumlahHalaman = max(1, (int) ceil($jumlah / self::PER_HALAMAN));
            $halaman = min($diminta, $jumlahHalaman);
            $baris = $jumlah === 0
                ? []
                : DaftarDonatur::terbaru(
                    $this->periodeData,
                    $this->kiniData,
                    self::PER_HALAMAN,
                    ($halaman - 1) * self::PER_HALAMAN,
                )->values()->all();

            return [
                'baris' => $baris,
                'halaman' => $halaman,
                'jumlahHalaman' => $jumlahHalaman,
            ];
        }

        $daftar = $id === 'terbesar'
            ? DaftarDonatur::terbesar($this->periodeData, $this->kiniData, null)
            : DaftarDonatur::palingRutin($this->periodeData, $this->kiniData, null);

        $semuaBaris = $daftar->map(static fn (array $item): array => [
            'hamba_allah' => false,
            'urutan' => $item['urutan'],
            'nama' => $item['nama'],
            'nilai' => $id === 'terbesar'
                ? Rupiah::format($item['total'])
                : "{$item['kali']} kali",
        ])->values();

        if ($this->hambaAllah['jumlah'] > 0) {
            $semuaBaris->push([
                'hamba_allah' => true,
                'jumlah' => $this->hambaAllah['jumlah'],
                'total' => $this->hambaAllah['total'],
            ]);
        }

        $jumlahHalaman = max(1, (int) ceil($semuaBaris->count() / self::PER_HALAMAN));
        $halaman = min($diminta, $jumlahHalaman);

        return [
            'baris' => $semuaBaris->forPage($halaman, self::PER_HALAMAN)->values()->all(),
            'halaman' => $halaman,
            'jumlahHalaman' => $jumlahHalaman,
        ];
    }

    /**
     * @param  array{periode?: string, bulan?: string, tab?: string, halaman?: int}  $ubah
     */
    public function tautan(array $ubah = []): string
    {
        $semua = ($ubah['periode'] ?? ($this->semua ? 'semua' : 'bulan')) === 'semua';
        $tabSah = $semua ? ['terbesar', 'rutin'] : ['terbaru', 'terbesar', 'rutin'];
        $bulan = $ubah['bulan'] ?? $this->bulanTerpilih->format('Y-m');
        $tab = $ubah['tab'] ?? $this->tabTerpilih;

        if (! in_array($tab, $tabSah, true)) {
            $tab = $tabSah[0];
        }

        $halaman = (int) ($ubah['halaman'] ?? 1);
        $param = [];

        if ($semua) {
            $param['periode'] = 'semua';
        } elseif ($bulan !== $this->bulanBerjalan->format('Y-m')) {
            $param['bulan'] = $bulan;
        }

        if ($tab !== $tabSah[0]) {
            $param['tab'] = $tab;
        }

        if ($halaman > 1) {
            $param['halaman'] = $halaman;
        }

        return route('donatur', $param);
    }

    public function labelBulan(string $kunci): string
    {
        return CarbonImmutable::createFromFormat('!Y-m', $kunci, 'Asia/Jakarta')
            ->locale('id')
            ->translatedFormat('F Y');
    }

    public function formatWaktu(CarbonImmutable $waktu, bool $denganJam = true): string
    {
        $wib = $waktu->setTimezone('Asia/Jakarta');
        $hariIni = $this->kini->startOfDay();

        if ($wib->isSameDay($hariIni)) {
            $tanggal = 'Hari ini';
        } elseif ($wib->isSameDay($hariIni->subDay())) {
            $tanggal = 'Kemarin';
        } else {
            $formatTanggal = $wib->year === $this->kini->year ? 'j M' : 'j M Y';
            $tanggal = $wib->locale('id')->translatedFormat($formatTanggal);
        }

        if (! $denganJam) {
            return $tanggal;
        }

        return "{$tanggal}, {$wib->format('H:i')}";
    }

    private function halamanDiminta(): int
    {
        if (is_int($this->halaman)) {
            return $this->halaman >= 1 ? $this->halaman : 1;
        }

        if (is_string($this->halaman) && preg_match('/^[1-9]\d*\z/', $this->halaman) === 1) {
            $angka = filter_var($this->halaman, FILTER_VALIDATE_INT);

            return is_int($angka) && $angka >= 1 ? $angka : PHP_INT_MAX;
        }

        return 1;
    }
};
?>

@php
    $tabSah = $this->tabSah;
    $tabAktif = $this->tabTerpilih;
    $ringkasan = $this->ringkasan;
    $bulanSebelum = $this->bulanSebelum;
    $bulanSesudah = $this->bulanSesudah;
    $labelPeriode = $this->semua
        ? 'sepanjang masa'
        : $this->bulanTerpilih->locale('id')->translatedFormat('F Y');
    $teksKosong = $this->bulanPertama === null
        ? 'Belum ada sedekah lewat website.'
        : 'Belum ada sedekah lewat website bulan ini.';
    $labelTab = [
        'terbaru' => 'Terbaru',
        'terbesar' => 'Terbesar',
        'rutin' => 'Paling rutin',
    ];
@endphp

<div class="donatur" x-data="tabHalaman({ sah: @js($tabSah), bawaan: @js($tabSah[0]), param: 'tab', judul: '.donatur-judul', wadah: '.donatur-pilih-wadah', hapus: ['halaman'] })">
    <div class="donatur-judul">
        <h1>Donatur</h1>
    </div>

    <div class="donatur-susun">
        <div class="donatur-kanan">
            <div class="donatur-ringkas">
                <nav class="donatur-periode" aria-label="Periode">
                    <a
                        href="{{ $this->tautan(['periode' => 'bulan', 'halaman' => 1]) }}"
                        wire:navigate
                        @if (! $this->semua) aria-current="true" @endif
                    >Per bulan</a>
                    <a
                        href="{{ $this->tautan(['periode' => 'semua', 'halaman' => 1]) }}"
                        wire:navigate
                        @if ($this->semua) aria-current="true" @endif
                    >Sepanjang masa</a>
                </nav>

                @if (! $this->semua)
                    <nav class="donatur-bulan" aria-label="Pilih bulan">
                        @if ($bulanSebelum !== null)
                            <a
                                class="donatur-panah"
                                href="{{ $this->tautan(['bulan' => $bulanSebelum, 'halaman' => 1]) }}"
                                wire:navigate
                                aria-label="Bulan sebelumnya: {{ $this->labelBulan($bulanSebelum) }}"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M15 6l-6 6 6 6" />
                                </svg>
                            </a>
                        @else
                            <span class="donatur-panah" aria-hidden="true"></span>
                        @endif

                        <p>{{ $labelPeriode }}</p>

                        @if ($bulanSesudah !== null)
                            <a
                                class="donatur-panah"
                                href="{{ $this->tautan(['bulan' => $bulanSesudah, 'halaman' => 1]) }}"
                                wire:navigate
                                aria-label="Bulan berikutnya: {{ $this->labelBulan($bulanSesudah) }}"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                    <path d="M9 6l6 6-6 6" />
                                </svg>
                            </a>
                        @else
                            <span class="donatur-panah" aria-hidden="true"></span>
                        @endif
                    </nav>
                @endif

                <section class="donatur-total" aria-label="Ringkasan {{ $labelPeriode }}">
                    <p class="donatur-rp">{{ Rupiah::format($ringkasan['total']) }}</p>
                    @if ($ringkasan['donatur'] > 0)
                        <p>dari {{ $ringkasan['donatur'] }} jamaah</p>
                    @endif
                </section>
            </div>

            <p class="donatur-catatan">Hanya sedekah lewat website yang dihitung.</p>
        </div>

        <div class="donatur-kiri">
            <div class="donatur-pilih-wadah">
                <div class="donatur-pilih" role="tablist" aria-label="Daftar donatur">
                    @foreach ($tabSah as $idTab)
                        @php
                            $aktif = $tabAktif === $idTab;
                        @endphp
                        <button
                            type="button"
                            wire:key="tab-{{ $idTab }}"
                            role="tab"
                            id="tab-{{ $idTab }}"
                            aria-controls="panel-{{ $idTab }}"
                            aria-selected="{{ $aktif ? 'true' : 'false' }}"
                            tabindex="{{ $aktif ? '0' : '-1' }}"
                            data-pilih="{{ $idTab }}"
                        >{{ $labelTab[$idTab] }}</button>
                    @endforeach
                </div>
            </div>

            @foreach ($tabSah as $idTab)
                @php
                    $aktif = $tabAktif === $idTab;
                    $panel = $this->panel($idTab);
                    $judulPanel = match ($idTab) {
                        'terbaru' => "Sedekah terbaru {$labelPeriode}",
                        'terbesar' => "Sedekah terbesar {$labelPeriode}",
                        default => "Paling rutin {$labelPeriode}",
                    };
                @endphp
                <section
                    wire:key="panel-{{ $idTab }}"
                    id="panel-{{ $idTab }}"
                    class="donatur-panel"
                    role="tabpanel"
                    aria-labelledby="tab-{{ $idTab }}"
                    data-panel="{{ $idTab }}"
                    @if (! $aktif) hidden="until-found" @endif
                >
                    <h2
                        tabindex="-1"
                        x-init="try { if (sessionStorage.getItem('donatur-gulir') === 'panel-{{ $idTab }}') { sessionStorage.removeItem('donatur-gulir'); $el.scrollIntoView({ block: 'start' }); $el.focus({ preventScroll: true }) } } catch (e) {}"
                    >{{ $judulPanel }}</h2>

                    @if ($panel['baris'] === [])
                        <p class="donatur-kosong">{{ $teksKosong }}</p>
                    @elseif ($idTab === 'terbaru')
                        <ul class="donatur-daftar">
                            @foreach ($panel['baris'] as $baris)
                                <li wire:key="terbaru-{{ $panel['halaman'] }}-{{ $loop->index }}">
                                    <span class="donatur-nama">{{ $baris['nama'] }}<small>{{ $this->formatWaktu($baris['waktu'], ! $baris['hamba_allah']) }}</small></span>
                                    <span class="donatur-rp">{{ Rupiah::format($baris['nominal']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <ol class="donatur-daftar donatur-urut">
                            @foreach ($panel['baris'] as $baris)
                                @if ($baris['hamba_allah'])
                                    <li wire:key="{{ $idTab }}-hamba-allah" class="donatur-ha">
                                        <span class="donatur-no" aria-hidden="true"></span>
                                        <span class="donatur-nama">Hamba Allah<small>{{ $baris['jumlah'] }} sedekah</small></span>
                                        <span class="donatur-rp">{{ Rupiah::format($baris['total']) }}</span>
                                    </li>
                                @else
                                    <li wire:key="{{ $idTab }}-{{ $panel['halaman'] }}-{{ $loop->index }}">
                                        <span class="donatur-no">{{ $baris['urutan'] }}</span>
                                        <span class="donatur-nama">{{ $baris['nama'] }}</span>
                                        <span class="donatur-rp">{{ $baris['nilai'] }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ol>
                    @endif

                    @if ($panel['jumlahHalaman'] > 1)
                        <nav class="donatur-halaman" aria-label="Halaman daftar">
                            <p>Halaman {{ $panel['halaman'] }} dari {{ $panel['jumlahHalaman'] }}</p>

                            @if ($panel['halaman'] > 1)
                                <a
                                    class="donatur-hal-seb"
                                    href="{{ $this->tautan(['tab' => $idTab, 'halaman' => $panel['halaman'] - 1]) }}"
                                    wire:navigate
                                    x-on:click="try { sessionStorage.setItem('donatur-gulir', 'panel-{{ $idTab }}') } catch (e) {}"
                                >
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M15 6l-6 6 6 6" />
                                    </svg>
                                    Sebelumnya
                                </a>
                            @else
                                <span class="donatur-hal-seb" aria-hidden="true"></span>
                            @endif

                            @if ($panel['halaman'] < $panel['jumlahHalaman'])
                                <a
                                    class="donatur-hal-ses"
                                    href="{{ $this->tautan(['tab' => $idTab, 'halaman' => $panel['halaman'] + 1]) }}"
                                    wire:navigate
                                    x-on:click="try { sessionStorage.setItem('donatur-gulir', 'panel-{{ $idTab }}') } catch (e) {}"
                                >
                                    Berikutnya
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                                        <path d="M9 6l6 6-6 6" />
                                    </svg>
                                </a>
                            @else
                                <span class="donatur-hal-ses" aria-hidden="true"></span>
                            @endif
                        </nav>
                    @endif
                </section>
            @endforeach
        </div>
    </div>
</div>
