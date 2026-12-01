<?php

use App\Models\Kabar;
use App\Models\Kampanye;
use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use App\Support\JadwalSholat;
use App\Support\Keuangan;
use App\Support\LaporanBulanan;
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
        return JadwalKegiatan::terdekat();
    }

    /**
     * @return Collection<int, Kabar>
     */
    #[Computed]
    public function daftarKabar(): Collection
    {
        return Kabar::untukBeranda();
    }

    public function formatTanggalKegiatan(CarbonImmutable $mulai): string
    {
        $hariIni = $this->sekarang->startOfDay();

        if ($mulai->isSameDay($hariIni)) {
            return 'Hari ini';
        }

        if ($mulai->isSameDay($hariIni->addDay())) {
            return 'Besok';
        }

        return JadwalKegiatan::formatTanggalDenganHari($mulai);
    }

    public function formatTanggalKabar(Kabar $kabar): string
    {
        $waktu = $kabar->created_at?->setTimezone('Asia/Jakarta');

        if ($waktu === null) {
            return '';
        }

        return $waktu->locale('id')->translatedFormat('j F Y');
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

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
@endphp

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
            <ol class="lima-waktu" aria-label="Lima waktu sholat hari ini">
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

    <main id="isi" class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6">
        <div class="beranda grid grid-cols-[minmax(0,1fr)] gap-10 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)] lg:items-start lg:gap-x-12">

    @if ($this->kegiatanTerdekat->isNotEmpty())
        <section aria-labelledby="kegiatan-terdekat" class="px-4 sm:px-0">
            <h2 id="kegiatan-terdekat" class="text-xl font-bold">{!! $lengkung !!}Kegiatan Terdekat</h2>

            <ul class="mt-4 divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->kegiatanTerdekat as $item)
                    @php
                        $kegiatan = $item->kegiatan;
                        $meta = array_values(array_filter([
                            $kegiatan->jenis->label(),
                            filled($kegiatan->pemateri) ? $kegiatan->pemateri : null,
                            filled($kegiatan->tempat) ? $kegiatan->tempat : null,
                        ]));
                    @endphp
                    <li wire:key="beranda-kegiatan-{{ $kegiatan->id }}-{{ $item->mulai->format('Y-m-d') }}" class="py-4">
                        <h3 class="min-w-0 font-bold text-neutral-900">
                            <a
                                href="{{ route('kegiatan.detail', $kegiatan) }}"
                                wire:navigate
                                class="underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]"
                            >
                                {{ $kegiatan->judul }}
                            </a>
                        </h3>

                        <p class="mt-1.5 flex flex-wrap items-baseline gap-x-1.5 text-neutral-700 tabular-nums">
                            <span>{{ $this->formatTanggalKegiatan($item->mulai) }}</span>
                            <span aria-hidden="true"> · </span>
                            @if ($item->libur !== null)
                                <span class="inline-flex items-center rounded-md border border-neutral-400 bg-white px-2.5 py-0.5 text-sm font-semibold text-neutral-900">
                                    Libur
                                </span>
                            @else
                                <span class="font-semibold text-neutral-900">{{ JadwalKegiatan::formatWaktu($kegiatan, $item->mulai) }}</span>
                            @endif
                        </p>

                        @if ($meta !== [])
                            <p class="mt-1 text-sm text-neutral-600 [overflow-wrap:anywhere]">
                                {{ implode(' · ', $meta) }}
                            </p>
                        @endif

                        @if ($item->libur !== null && filled($item->libur->alasan))
                            <p class="mt-1 text-sm font-medium text-neutral-700 [overflow-wrap:anywhere]">
                                Alasan Libur: {{ $item->libur->alasan }}
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>

            <a
                href="{{ route('kegiatan') }}"
                wire:navigate
                class="mt-4 inline-flex min-h-11 items-center gap-1 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neutral-900"
            >
                Lihat semua kegiatan
                <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
            </a>
        </section>
    @endif

    @if ($this->daftarKabar->isNotEmpty())
        <section aria-labelledby="kabar-beranda" class="px-4 sm:px-0">
            <h2 id="kabar-beranda" class="text-xl font-bold">{!! $lengkung !!}Kabar</h2>

            <ul class="mt-4 divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->daftarKabar as $kabar)
                    <li wire:key="beranda-kabar-{{ $kabar->id }}" class="py-4">
                        <h3 class="font-bold text-neutral-900">
                            <a
                                href="{{ route('kabar.detail', $kabar) }}"
                                wire:navigate
                                class="underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]"
                            >
                                {{ $kabar->judul }}
                            </a>
                        </h3>

                        @if ($kabar->created_at !== null)
                            <p class="mt-1 text-sm text-neutral-600">
                                <time datetime="{{ $kabar->created_at->setTimezone('Asia/Jakarta')->toIso8601String() }}">
                                    {{ $this->formatTanggalKabar($kabar) }}
                                </time>
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>

            <a
                href="{{ route('kabar') }}"
                wire:navigate
                class="mt-4 inline-flex min-h-11 items-center gap-1 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neutral-900"
            >
                Lihat semua kabar
                <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
            </a>
        </section>
    @endif

    <section aria-labelledby="kas-masjid" class="px-4 sm:px-0">
        <h2 id="kas-masjid" class="text-xl font-bold">{!! $lengkung !!}Kas Masjid</h2>

        @if ($this->kas)
            <a
                href="{{ route('keuangan') }}"
                wire:navigate
                class="group mt-4 block border-y border-neutral-200 py-5 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neutral-900"
            >
                <span class="block text-[clamp(1.25rem,10vw,2.25rem)] font-bold tracking-tight tabular-nums [overflow-wrap:anywhere]">{{ $this->kas['total'] }}</span>
                <span class="mt-1 block text-neutral-600">Saldo semua Dana per {{ $this->kas['per'] }} · sudah Tutup Buku</span>
                <span class="mt-3 inline-flex items-center gap-1 font-semibold underline decoration-neutral-300 decoration-2 underline-offset-6 group-hover:decoration-emas">
                    Lihat laporan keuangan
                    <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
                </span>
            </a>
        @else
            <p class="mt-4 border-y border-neutral-200 py-5 text-neutral-600">
                Laporan keuangan tampil sesudah Tutup Buku pertama.
            </p>
        @endif
    </section>

    <section aria-labelledby="infaq-donasi" class="px-4 sm:px-0">
        <h2 id="infaq-donasi" class="text-xl font-bold">{!! $lengkung !!}Infaq dan Donasi</h2>

        @if ($this->kampanye)
            <div class="mt-4 border-y border-neutral-200 py-5">
                <h3 id="kampanye-beranda-judul" class="font-bold text-neutral-900">{{ $this->kampanye['judul'] }}</h3>

                <div
                    role="progressbar"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $this->kampanye['persen'] }}"
                    aria-valuetext="{{ $this->kampanye['terkumpul'] }} terkumpul dari target {{ $this->kampanye['target'] }}"
                    aria-labelledby="kampanye-beranda-judul"
                    class="mt-3 h-2 w-full overflow-hidden rounded-full bg-neutral-200"
                >
                    <div class="h-full rounded-full bg-emas" style="width: {{ $this->kampanye['persen'] }}%"></div>
                </div>

                <p class="mt-2.5 text-neutral-600 tabular-nums">
                    <span class="font-semibold text-neutral-900">{{ $this->kampanye['terkumpul'] }}</span> terkumpul dari target <span class="font-semibold text-neutral-900">{{ $this->kampanye['target'] }}</span>{{ $this->kampanye['tercapai'] ? ' · Target tercapai' : '' }}
                </p>
            </div>
        @endif

        <a
            href="{{ route('donasi') }}"
            wire:navigate
            class="mt-6 flex min-h-12 items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
        >
            Infaq sekarang
        </a>
    </section>
        </div>
    </main>
</div>
