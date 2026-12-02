<?php

use App\Enums\PeriodeDonatur;
use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Kabar;
use App\Models\Kampanye;
use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use App\Support\JadwalSholat;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
use App\Support\Qris\DaftarDonatur;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    private const LIMA_WAKTU = [
        'subuh' => 'Subuh',
        'dzuhur' => 'Zuhur',
        'ashar' => 'Asar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    #[Computed]
    public function sekarang(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    /**
     * @return array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}
     */
    #[Computed]
    public function jadwalHariIni(): array
    {
        return JadwalSholat::hari($this->sekarang->startOfDay());
    }

    /**
     * @return list<array{nama: string, jam: string, t: int}>
     */
    #[Computed]
    public function waktuHariIni(): array
    {
        return $this->limaWaktu($this->sekarang->startOfDay(), $this->jadwalHariIni);
    }

    /**
     * @return array{nama: string, jam: string, t: int}
     */
    #[Computed]
    public function subuhBesok(): array
    {
        return $this->limaWaktu($this->sekarang->startOfDay()->addDay())[0];
    }

    /** Indeks waktu berikutnya hari ini, atau -1 bila semua sudah lewat (berikutnya Subuh besok). */
    #[Computed]
    public function indeksBerikutnya(): int
    {
        $sekarang = $this->sekarang->getTimestampMs();

        foreach ($this->waktuHariIni as $i => $waktu) {
            if ($waktu['t'] > $sekarang) {
                return $i;
            }
        }

        return -1;
    }

    /**
     * @return array{nama: string, jam: string, t: int}
     */
    #[Computed]
    public function berikutnya(): array
    {
        $i = $this->indeksBerikutnya;

        return $i >= 0
            ? $this->waktuHariIni[$i]
            : ['nama' => 'Subuh besok'] + $this->subuhBesok;
    }

    #[Computed]
    public function sisaWaktu(): string
    {
        $menit = (int) ceil(($this->berikutnya['t'] - $this->sekarang->getTimestampMs()) / 60000);
        $jam = intdiv($menit, 60);
        $menit %= 60;

        return match (true) {
            $jam === 0 && $menit < 1 => 'kurang dari 1 menit lagi',
            $jam === 0 => "{$menit} menit lagi",
            $menit === 0 => "{$jam} jam lagi",
            default => "{$jam} jam {$menit} menit lagi",
        };
    }

    #[Computed]
    public function dataWaktu(): string
    {
        $sekarang = $this->sekarang->getTimestampMs();
        $tanggal = $this->sekarang->format('Y-m-d');
        $jadwal = $this->jadwalHariIni;
        $batas = fn (string $jam): int => CarbonImmutable::parse("{$tanggal} {$jam}", 'Asia/Jakarta')->getTimestampMs();

        return match (true) {
            $sekarang < $batas($jadwal['subuh']) || $sekarang >= $batas($jadwal['isya']) => 'isya',
            $sekarang < $batas($jadwal['terbit']) => 'subuh',
            $sekarang < $batas($jadwal['ashar']) => 'siang',
            $sekarang < $batas($jadwal['maghrib']) => 'asar',
            default => 'maghrib',
        };
    }

    /**
     * @return array{jadwal: array{subuh: string, terbit: string, zuhur: string, asar: string, maghrib: string, isya: string}, subuhBesok: string, jumat: bool, tanggal: string}
     */
    #[Computed]
    public function dataLangit(): array
    {
        $jadwal = $this->jadwalHariIni;

        return [
            'jadwal' => [
                'subuh' => $jadwal['subuh'],
                'terbit' => $jadwal['terbit'],
                'zuhur' => $jadwal['dzuhur'],
                'asar' => $jadwal['ashar'],
                'maghrib' => $jadwal['maghrib'],
                'isya' => $jadwal['isya'],
            ],
            'subuhBesok' => $this->subuhBesok['jam'],
            'jumat' => $this->sekarang->isFriday(),
            'tanggal' => $this->sekarang->format('Y-m-d'),
        ];
    }

    /**
     * Saldo semua Dana di akhir bulan terakhir yang sudah Tutup Buku.
     *
     * @return array{total: string, per: string}|null
     */
    #[Computed]
    public function kas(): ?array
    {
        $bulan = app(Keuangan::class)->bulanTerakhirDitutup();

        if ($bulan === null) {
            return null;
        }

        $laporan = LaporanBulanan::buat($bulan->year, $bulan->month);

        return [
            'total' => Rupiah::format(array_sum(array_column($laporan['dana'], 'saldo_akhir_bulan'))),
            'per' => $bulan->endOfMonth()->locale('id')->translatedFormat('j F Y'),
        ];
    }

    /**
     * Kampanye teratas yang sedang tampil di beranda.
     *
     * @return array{judul: string, terkumpul: string, target: string, tercapai: bool, persen: int}|null
     */
    #[Computed]
    public function kampanye(): ?array
    {
        $kampanye = Kampanye::tampil()->first();

        if ($kampanye === null) {
            return null;
        }

        $terkumpul = $kampanye->terkumpul();

        return [
            'judul' => $kampanye->judul,
            'terkumpul' => Rupiah::format($terkumpul),
            'target' => Rupiah::format($kampanye->target),
            'tercapai' => $kampanye->tercapai($terkumpul),
            'persen' => $kampanye->persen($terkumpul),
        ];
    }

    /**
     * @return Collection<int, JadwalItem>
     */
    #[Computed]
    public function kegiatanTerdekat(): Collection
    {
        return JadwalKegiatan::terdekat(14, 50)
            ->unique(fn (JadwalItem $item): int => $item->kegiatan->id)
            ->take(5)
            ->values();
    }

    /**
     * @return Collection<int, Kabar>
     */
    #[Computed]
    public function daftarKabar(): Collection
    {
        return Kabar::untukBeranda();
    }

    /**
     * @return Collection<int, array{nama: string, nominal: int, waktu: CarbonImmutable}>
     */
    #[Computed]
    public function donaturTerbaru(): Collection
    {
        return DaftarDonatur::terbaru(PeriodeDonatur::Semua, $this->sekarang, 3);
    }

    public function awalanHariKegiatan(CarbonImmutable $mulai): ?string
    {
        $hariIni = $this->sekarang->startOfDay();

        if ($mulai->isSameDay($hariIni)) {
            return 'Hari ini';
        }

        if ($mulai->isSameDay($hariIni->addDay())) {
            return 'Besok';
        }

        return null;
    }

    public function tempatAtauPemateri(Kegiatan $kegiatan): ?string
    {
        if (filled($kegiatan->tempat)) {
            return $kegiatan->tempat;
        }

        return filled($kegiatan->pemateri) ? $kegiatan->pemateri : null;
    }

    /**
     * @param  array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}|null  $jadwal
     * @return list<array{nama: string, jam: string, t: int}>
     */
    private function limaWaktu(CarbonImmutable $hari, ?array $jadwal = null): array
    {
        $jadwal ??= JadwalSholat::hari($hari);
        $jumat = $hari->isFriday();
        $hasil = [];

        foreach (self::LIMA_WAKTU as $kunci => $nama) {
            $hasil[] = [
                'nama' => $kunci === 'dzuhur' && $jumat ? 'Jumat' : $nama,
                'jam' => $jadwal[$kunci],
                't' => CarbonImmutable::parse($hari->format('Y-m-d').' '.$jadwal[$kunci], 'Asia/Jakarta')->getTimestampMs(),
            ];
        }

        return $hasil;
    }
};
?>

<div class="flex-1">
    <div class="langit" data-waktu="{{ $this->dataWaktu }}" x-data="atapSujud(@js($this->dataLangit))">
        <x-kop />

        <div class="wadah">
            <section class="jam" aria-labelledby="menuju">
                <p class="besar angka"><span class="sr-only">Jam sekarang </span><time x-ref="jam">{{ $this->sekarang->format('H:i') }}</time><small x-ref="detik" aria-hidden="true"></small></p>
                <h1 class="menuju" id="menuju"><span class="waktu-nama" x-ref="nama">Menuju {{ $this->berikutnya['nama'] }}</span> <span class="sisa" x-ref="sisa">{{ $this->sisaWaktu }}</span></h1>
                <p class="tanggal">{{ $this->sekarang->locale('id')->translatedFormat('l, j F Y') }} · Surabaya</p>
            </section>
        </div>

        <div class="atap buka" x-ref="atap">
            <ol class="lima-waktu" role="list" aria-label="Lima waktu sholat hari ini">
                @foreach ($this->waktuHariIni as $i => $waktu)
                    <li
                        @class([
                            'titik',
                            'lewat' => $this->indeksBerikutnya < 0 || $i < $this->indeksBerikutnya,
                            'berikut' => $i === $this->indeksBerikutnya,
                        ])
                        @if ($i === $this->indeksBerikutnya) aria-current="time" @endif
                    >{{ $waktu['nama'] }} <b>{{ $waktu['jam'] }}</b></li>
                @endforeach
            </ol>
        </div>
    </div>

    <main id="isi" class="wadah">
        <div class="isi">
            <div class="kolom-utama">
                @if ($this->kegiatanTerdekat->isNotEmpty())
                    <section class="bagian kegiatan" aria-labelledby="kegiatan-terdekat">
                        <div class="bagian-kepala">
                            <h2 id="kegiatan-terdekat">Kegiatan terdekat</h2>
                            <a href="{{ route('kegiatan') }}" wire:navigate aria-label="Semua kegiatan">Semua</a>
                        </div>

                        @foreach ($this->kegiatanTerdekat as $item)
                            @php
                                $kegiatan = $item->kegiatan;
                                $mulai = $item->mulai->setTimezone('Asia/Jakarta');
                                $awalanHari = $this->awalanHariKegiatan($mulai);
                                $tambahan = $this->tempatAtauPemateri($kegiatan);
                            @endphp
                            <a
                                href="{{ route('kegiatan.detail', $kegiatan) }}"
                                wire:navigate
                                wire:key="beranda-kegiatan-{{ $kegiatan->id }}-{{ $mulai->format('Y-m-d') }}"
                                class="baris"
                            >
                                <div class="tgl">
                                    <b>{{ $mulai->format('d') }}</b>
                                    <span>{{ $mulai->locale('id')->translatedFormat('D') }}</span>
                                </div>
                                <div>
                                    <h3>{{ $kegiatan->judul }}</h3>
                                    <p class="baris-meta">
                                        @if ($awalanHari !== null)
                                            <span>{{ $awalanHari }}</span>
                                            <span aria-hidden="true"> · </span>
                                        @endif
                                        @if ($item->libur !== null)
                                            <span class="status">Libur</span>
                                        @else
                                            <span class="angka">{{ JadwalKegiatan::formatWaktu($kegiatan, $mulai) }}</span>
                                        @endif
                                        @if ($tambahan !== null)
                                            <span aria-hidden="true"> · </span>
                                            <span>{{ $tambahan }}</span>
                                        @endif
                                    </p>
                                    @if ($item->libur !== null && filled($item->libur->alasan))
                                        <p class="alasan-libur">Alasan Libur: {{ $item->libur->alasan }}</p>
                                    @endif
                                </div>
                            </a>
                        @endforeach
                    </section>
                @endif

                @if ($this->daftarKabar->isNotEmpty())
                    <section class="bagian kabar" aria-labelledby="kabar-beranda">
                        <div class="bagian-kepala">
                            <h2 id="kabar-beranda">Kabar terbaru</h2>
                            <a href="{{ route('kabar') }}" wire:navigate aria-label="Semua kabar">Semua</a>
                        </div>

                        @foreach ($this->daftarKabar as $kabar)
                            @php
                                $waktuKabar = $kabar->created_at?->setTimezone('Asia/Jakarta');
                            @endphp
                            <a
                                href="{{ route('kabar.detail', $kabar) }}"
                                wire:navigate
                                wire:key="beranda-kabar-{{ $kabar->id }}"
                                class="baris"
                            >
                                <div class="tgl">
                                    @if ($waktuKabar !== null)
                                        <time datetime="{{ $waktuKabar->toIso8601String() }}">
                                            <b>{{ $waktuKabar->format('d') }}</b>
                                            <span>{{ $waktuKabar->locale('id')->translatedFormat('M') }}</span>
                                        </time>
                                    @endif
                                </div>
                                <div>
                                    <h3>{{ $kabar->judul }}</h3>
                                </div>
                            </a>
                        @endforeach
                    </section>
                @endif
            </div>

            <aside class="kolom-samping">
                <section class="bagian sedekah" aria-labelledby="judul-sedekah">
                    <h2 id="judul-sedekah">Sedekah</h2>

                    @if ($this->kas)
                        <p class="bukti">
                            Kas masjid per {{ $this->kas['per'] }} · <span class="whitespace-nowrap">sudah Tutup Buku</span>
                        </p>
                        <p class="kas">
                            <b class="angka">{{ $this->kas['total'] }}</b>
                            <a href="{{ route('keuangan') }}" wire:navigate>Laporan</a>
                        </p>
                    @else
                        <p class="bukti">
                            Laporan keuangan tampil sesudah Tutup Buku pertama.
                        </p>
                    @endif

                    @if ($this->kampanye)
                        <div class="kampanye">
                            <div class="kampanye-kepala">
                                <h3 id="kampanye-beranda-judul">{{ $this->kampanye['judul'] }}</h3>
                                <a href="{{ route('donasi') }}" wire:navigate>Donasi</a>
                            </div>

                            <div
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $this->kampanye['persen'] }}"
                                aria-valuetext="{{ $this->kampanye['terkumpul'] }} dari {{ $this->kampanye['target'] }}{{ $this->kampanye['tercapai'] ? ' · Target tercapai' : '' }}"
                                aria-labelledby="kampanye-beranda-judul"
                                class="progres-jalur"
                            >
                                <div class="progres-isi" style="width: {{ $this->kampanye['persen'] }}%"></div>
                            </div>

                            <p class="kampanye-angka angka">
                                <b>{{ $this->kampanye['terkumpul'] }}</b> dari <b>{{ $this->kampanye['target'] }}</b>{{ $this->kampanye['tercapai'] ? ' · Target tercapai' : '' }}
                            </p>
                        </div>
                    @endif

                    <a href="{{ Sedekah::getUrl() }}" class="tombol">
                        Sedekah lewat QRIS
                    </a>

                    @guest
                        <p class="catatan">Perlu masuk dengan akun Google.</p>
                    @endguest
                </section>

                @if ($this->donaturTerbaru->isNotEmpty())
                    <section class="bagian donatur" aria-labelledby="donatur-terbaru">
                        <div class="bagian-kepala">
                            <h2 id="donatur-terbaru">Donatur terbaru</h2>
                            <a href="{{ route('donatur') }}" wire:navigate aria-label="Semua donatur">Semua</a>
                        </div>

                        <ul>
                            @foreach ($this->donaturTerbaru as $donatur)
                                <li wire:key="beranda-donatur-{{ $loop->index }}">
                                    <span>{{ $donatur['nama'] }}</span>
                                    <span class="angka">{{ Rupiah::format($donatur['nominal']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </aside>
        </div>
    </main>
</div>
