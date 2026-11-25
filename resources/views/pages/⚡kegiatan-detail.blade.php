<?php

use App\Models\Kegiatan;
use App\Models\KegiatanLibur;
use App\Support\JadwalKegiatan;
use App\Support\JadwalSholat;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    private const int HARI_MAKS = 366;

    /**
     * @var array<int, string>
     */
    private const array NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Ahad',
    ];

    /**
     * @var array<int, string>
     */
    private const array NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @var array<string, string>
     */
    private const array NAMA_BADAL = [
        'subuh' => 'Subuh',
        'dzuhur' => 'Dzuhur',
        'ashar' => 'Ashar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    public Kegiatan $kegiatan;

    public function mount(Kegiatan $kegiatan): void
    {
        if (! $kegiatan->tampil) {
            abort(404);
        }

        $this->kegiatan = $kegiatan;
    }

    /**
     * Menghitung maksimal 5 jadwal mendatang untuk Kegiatan rutin, termasuk yang Libur.
     *
     * @return list<array{tanggal: string, waktu: string, apakah_libur: bool, alasan_libur: ?string}>
     */
    #[Computed]
    public function jadwalBerikutnya(): array
    {
        if (! $this->kegiatan->rutin) {
            return [];
        }

        $sekarang = now('Asia/Jakarta')->toImmutable();
        $dari = $sekarang->startOfDay();
        $sampai = $dari->addDays(self::HARI_MAKS);
        $tanggals = JadwalKegiatan::tanggalAntara($this->kegiatan, $dari, $sampai);

        if ($tanggals === []) {
            return [];
        }

        $liburs = $this->kegiatan->libur()
            ->whereBetween('tanggal', [$dari->format('Y-m-d'), $sampai->format('Y-m-d')])
            ->get()
            ->keyBy(fn (KegiatanLibur $item): string => $item->tanggal->format('Y-m-d'));

        $cacheSholat = [];
        $hasil = [];

        foreach ($tanggals as $tanggal) {
            $waktuMulai = $this->waktuMulaiUntukTanggal($tanggal, $cacheSholat);
            if ($waktuMulai === null || $waktuMulai->addHours(2)->lt($sekarang)) {
                continue;
            }

            $libur = $liburs->get($tanggal->format('Y-m-d'));

            $hasil[] = [
                'tanggal' => self::formatTanggalDenganHari($tanggal),
                'waktu' => $this->formatWaktu($waktuMulai),
                'apakah_libur' => $libur !== null,
                'alasan_libur' => $libur?->alasan,
            ];

            if (count($hasil) >= 5) {
                break;
            }
        }

        return $hasil;
    }

    public function render(): mixed
    {
        if (! $this->kegiatan->tampil) {
            abort(404);
        }

        return $this->view()
            ->title($this->kegiatan->judul);
    }

    /**
     * @param  array<string, array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}>  $cacheSholat
     */
    private function waktuMulaiUntukTanggal(CarbonImmutable $tanggal, array &$cacheSholat): ?CarbonImmutable
    {
        $badal = is_string($this->kegiatan->badal) ? strtolower(trim($this->kegiatan->badal)) : '';

        if ($badal !== '' && isset(self::NAMA_BADAL[$badal])) {
            $kunci = $tanggal->format('Y-m-d');
            $cacheSholat[$kunci] ??= JadwalSholat::hari($tanggal);
            $jam = self::parseJam($cacheSholat[$kunci][$badal] ?? null);

            return $jam !== null ? $tanggal->setTime($jam[0], $jam[1]) : null;
        }

        $jam = self::parseJam($this->kegiatan->jam);

        return $jam !== null ? $tanggal->setTime($jam[0], $jam[1]) : null;
    }

    private function formatWaktu(CarbonImmutable $waktuMulai): string
    {
        $badal = is_string($this->kegiatan->badal) ? strtolower(trim($this->kegiatan->badal)) : '';

        if ($badal !== '' && isset(self::NAMA_BADAL[$badal])) {
            return "ba'da ".self::NAMA_BADAL[$badal];
        }

        return 'pukul '.$waktuMulai->format('H.i');
    }

    /**
     * @return array{0: int, 1: int}|null
     */
    private static function parseJam(?string $jam): ?array
    {
        if ($jam === null || preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?$/', trim($jam), $cocok) !== 1) {
            return null;
        }

        return [(int) $cocok[1], (int) $cocok[2]];
    }

    private static function formatTanggalDenganHari(CarbonImmutable $tanggal): string
    {
        $hari = self::NAMA_HARI[$tanggal->dayOfWeekIso];
        $bulan = self::NAMA_BULAN[$tanggal->month];

        return "{$hari}, {$tanggal->day} {$bulan} {$tanggal->year}";
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $urlGambar = $kegiatan->urlGambar();
    $kalimatJadwal = JadwalKegiatan::kalimat($kegiatan);
    $tautanAlbumSah = filled($kegiatan->tautan_album) && str_starts_with(strtolower($kegiatan->tautan_album), 'https://');
@endphp

<div class="mx-auto max-w-3xl space-y-8">
    <nav aria-label="Navigasi kembali">
        <a
            href="{{ route('kegiatan') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-700 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:text-neutral-900 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 4 7 10l6 6"/></svg>
            Kegiatan
        </a>
    </nav>

    <article class="space-y-8">
        <header class="space-y-2">
            <p class="text-sm font-semibold text-neutral-600">{{ $kegiatan->jenis->label() }}</p>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl [overflow-wrap:anywhere]">
                {{ $kegiatan->judul }}
            </h1>
        </header>

        @if ($urlGambar !== null)
            <div>
                <img
                    src="{{ $urlGambar }}"
                    alt="{{ $kegiatan->judul }}"
                    loading="lazy"
                    class="aspect-[4/3] w-full rounded-lg border border-neutral-200 bg-neutral-100 object-contain"
                >
            </div>
        @endif

        <dl class="divide-y divide-neutral-200 border-y border-neutral-200">
            <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                <dt class="text-sm font-medium text-neutral-600">Jenis</dt>
                <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0">{{ $kegiatan->jenis->label() }}</dd>
            </div>
            @if ($kalimatJadwal !== '')
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Jadwal</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0">{{ $kalimatJadwal }}</dd>
                </div>
            @endif
            @if (filled($kegiatan->pemateri))
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Pemateri</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0">{{ $kegiatan->pemateri }}</dd>
                </div>
            @endif
            @if (filled($kegiatan->tema))
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Tema</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0">{{ $kegiatan->tema }}</dd>
                </div>
            @endif
            @if (filled($kegiatan->tempat))
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Tempat</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0">{{ $kegiatan->tempat }}</dd>
                </div>
            @endif
        </dl>

        @if (filled($kegiatan->keterangan))
            <section aria-labelledby="keterangan-heading" class="space-y-3">
                <h2 id="keterangan-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}Keterangan
                </h2>
                <p class="whitespace-pre-line text-neutral-700 [overflow-wrap:anywhere]">{{ $kegiatan->keterangan }}</p>
            </section>
        @endif

        @if ($kegiatan->rutin)
            <section aria-labelledby="lima-jadwal-heading" class="space-y-4">
                <h2 id="lima-jadwal-heading" class="text-xl font-bold text-neutral-900">
                    {!! $lengkung !!}5 jadwal berikutnya
                </h2>

                @if ($this->jadwalBerikutnya === [])
                    <p class="border-y border-neutral-200 py-5 text-neutral-600">
                        Tidak ada jadwal berikutnya.
                    </p>
                @else
                    <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                        @foreach ($this->jadwalBerikutnya as $index => $baris)
                            <li wire:key="berikutnya-{{ $index }}" class="py-3.5">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <span class="font-semibold text-neutral-900">{{ $baris['tanggal'] }}</span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-neutral-700 tabular-nums">{{ $baris['waktu'] }}</span>
                                        @if ($baris['apakah_libur'])
                                            <span class="inline-flex items-center rounded-md border border-neutral-400 bg-white px-2.5 py-0.5 text-sm font-semibold text-neutral-900">
                                                Libur
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                @if ($baris['apakah_libur'] && filled($baris['alasan_libur']))
                                    <p class="mt-1 text-sm text-neutral-700">
                                        Alasan Libur: {{ $baris['alasan_libur'] }}
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        @if ($tautanAlbumSah)
            <div class="border-t border-neutral-200 pt-6">
                <a
                    href="{{ $kegiatan->tautan_album }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    <span>Buka album foto</span>
                    <span class="sr-only">(buka di tab baru)</span>
                    <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                </a>
            </div>
        @endif
    </article>
</div>
