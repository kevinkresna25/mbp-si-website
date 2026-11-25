<?php

use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kegiatan')] class extends Component
{
    use WithPagination;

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

    /**
     * Jadwal 30 hari mendatang dikelompokkan per tanggal.
     *
     * @return Collection<int, array{tanggal_kunci: string, tanggal_label: string, items: Collection<int, JadwalItem>}>
     */
    #[Computed]
    public function akanDatang(): Collection
    {
        return JadwalKegiatan::terdekat(30, 50)
            ->groupBy(fn (JadwalItem $item): string => $item->mulai->format('Y-m-d'))
            ->map(function (Collection $grup, string $kunci): array {
                /** @var JadwalItem $pertama */
                $pertama = $grup->first();

                return [
                    'tanggal_kunci' => $kunci,
                    'tanggal_label' => self::formatTanggalDenganHari($pertama->mulai),
                    'items' => $grup->values(),
                ];
            })
            ->values();
    }

    /**
     * Daftar Kegiatan rutin yang masih aktif.
     *
     * @return Collection<int, Kegiatan>
     */
    #[Computed]
    public function kegiatanRutin(): Collection
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        return Kegiatan::tampil()
            ->where('rutin', true)
            ->where(function (Builder $query) use ($hariIni): void {
                $query->whereNull('sampai')
                    ->orWhere('sampai', '>=', $hariIni);
            })
            ->orderBy('judul')
            ->orderBy('id')
            ->get()
            ->reject(fn (Kegiatan $kegiatan): bool => JadwalKegiatan::sudahLewat($kegiatan))
            ->values();
    }

    /**
     * Arsip Kegiatan sekali yang sudah lewat, terbaru dulu.
     *
     * @return LengthAwarePaginator<int, Kegiatan>
     */
    #[Computed]
    public function sudahLewat(): LengthAwarePaginator
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        $lewatHariIniIds = Kegiatan::tampil()
            ->where('rutin', false)
            ->where('mulai', $hariIni)
            ->get()
            ->filter(fn (Kegiatan $kegiatan): bool => JadwalKegiatan::sudahLewat($kegiatan))
            ->pluck('id')
            ->all();

        return Kegiatan::tampil()
            ->where('rutin', false)
            ->where(function (Builder $query) use ($hariIni, $lewatHariIniIds): void {
                $query->where('mulai', '<', $hariIni);

                if ($lewatHariIniIds !== []) {
                    $query->orWhereIn('id', $lewatHariIniIds);
                }
            })
            ->orderByDesc('mulai')
            ->orderByDesc('jam')
            ->orderByDesc('id')
            ->paginate(12);
    }

    public function formatWaktu(Kegiatan $kegiatan, CarbonImmutable $mulai): string
    {
        if (is_string($kegiatan->badal) && isset(self::NAMA_BADAL[$kegiatan->badal])) {
            return "ba'da ".self::NAMA_BADAL[$kegiatan->badal];
        }

        return $mulai->format('H.i');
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
    $tautanJudul = 'font-bold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]';
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Kegiatan
        </h1>

        <a
            href="{{ route('galeri') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            Galeri
            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
        </a>
    </header>

    <section aria-labelledby="akan-datang-heading" class="space-y-5">
        <h2 id="akan-datang-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Akan datang
        </h2>

        @if ($this->akanDatang->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Belum ada kegiatan dalam 30 hari ke depan.
            </p>
        @else
            <div class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->akanDatang as $grup)
                    <section wire:key="grup-{{ $grup['tanggal_kunci'] }}" aria-labelledby="tanggal-{{ $grup['tanggal_kunci'] }}" class="py-5">
                        <h3 id="tanggal-{{ $grup['tanggal_kunci'] }}" class="text-lg font-bold text-neutral-900">
                            {{ $grup['tanggal_label'] }}
                        </h3>

                        <ul class="mt-3 divide-y divide-neutral-200">
                            @foreach ($grup['items'] as $item)
                                @php
                                    $kegiatan = $item->kegiatan;
                                    $meta = array_values(array_filter([
                                        $kegiatan->jenis->label(),
                                        filled($kegiatan->pemateri) ? $kegiatan->pemateri : null,
                                        filled($kegiatan->tempat) ? $kegiatan->tempat : null,
                                    ]));
                                @endphp
                                <li wire:key="datang-{{ $grup['tanggal_kunci'] }}-{{ $kegiatan->id }}" class="py-3 first:pt-0 last:pb-0">
                                    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                        <div class="min-w-0">
                                            <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate class="{{ $tautanJudul }}">
                                                {{ $kegiatan->judul }}
                                            </a>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-neutral-900 tabular-nums">
                                                {{ $this->formatWaktu($kegiatan, $item->mulai) }}
                                            </span>
                                            @if ($item->libur !== null)
                                                <span class="inline-flex items-center rounded-md border border-neutral-400 bg-white px-2.5 py-0.5 text-sm font-semibold text-neutral-900">
                                                    Libur
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($meta !== [])
                                        <p class="mt-1 text-sm text-neutral-600">
                                            {{ implode(' · ', $meta) }}
                                        </p>
                                    @endif

                                    @if ($item->libur !== null && filled($item->libur->alasan))
                                        <p class="mt-1 text-sm font-medium text-neutral-700">
                                            Alasan Libur: {{ $item->libur->alasan }}
                                        </p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </section>

    <section aria-labelledby="kegiatan-rutin-heading" class="space-y-5">
        <h2 id="kegiatan-rutin-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Kegiatan rutin
        </h2>

        @if ($this->kegiatanRutin->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Belum ada kegiatan rutin.
            </p>
        @else
            <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->kegiatanRutin as $kegiatan)
                    @php
                        $meta = array_values(array_filter([
                            $kegiatan->jenis->label(),
                            filled($kegiatan->pemateri) ? $kegiatan->pemateri : null,
                            filled($kegiatan->tempat) ? $kegiatan->tempat : null,
                        ]));
                    @endphp
                    <li wire:key="rutin-{{ $kegiatan->id }}" class="space-y-1 py-4">
                        <div>
                            <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate class="{{ $tautanJudul }}">
                                {{ $kegiatan->judul }}
                            </a>
                        </div>
                        <p class="text-neutral-700">{{ JadwalKegiatan::kalimat($kegiatan) }}</p>
                        @if ($meta !== [])
                            <p class="text-sm text-neutral-600">{{ implode(' · ', $meta) }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section aria-labelledby="sudah-lewat-heading" class="space-y-5">
        <h2 id="sudah-lewat-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Sudah lewat
        </h2>

        @if ($this->sudahLewat->isEmpty())
            <p class="border-y border-neutral-200 py-5 text-neutral-600">
                Belum ada kegiatan yang sudah lewat.
            </p>
        @else
            <ul class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->sudahLewat as $kegiatan)
                    @php
                        $meta = array_values(array_filter([
                            $kegiatan->jenis->label(),
                            filled($kegiatan->pemateri) ? $kegiatan->pemateri : null,
                            filled($kegiatan->tempat) ? $kegiatan->tempat : null,
                        ]));
                    @endphp
                    <li wire:key="lewat-{{ $kegiatan->id }}" class="space-y-1 py-4">
                        <div>
                            <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate class="{{ $tautanJudul }}">
                                {{ $kegiatan->judul }}
                            </a>
                        </div>
                        <p class="text-neutral-700">{{ JadwalKegiatan::kalimat($kegiatan) }}</p>
                        @if ($meta !== [])
                            <p class="text-sm text-neutral-600">{{ implode(' · ', $meta) }}</p>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($this->sudahLewat->hasPages())
                <nav aria-label="Navigasi halaman arsip kegiatan" class="flex flex-wrap items-center justify-between gap-3 pt-2">
                    <p class="text-sm text-neutral-600 tabular-nums">
                        Halaman {{ $this->sudahLewat->currentPage() }} dari {{ $this->sudahLewat->lastPage() }}
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($this->sudahLewat->onFirstPage())
                            <span class="inline-flex min-h-11 items-center rounded-lg border border-neutral-200 px-3.5 py-2 text-sm font-medium text-neutral-400">
                                Sebelumnya
                            </span>
                        @else
                            <button
                                type="button"
                                wire:click="previousPage"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60"
                            >
                                Sebelumnya
                            </button>
                        @endif

                        @if ($this->sudahLewat->hasMorePages())
                            <button
                                type="button"
                                wire:click="nextPage"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60"
                            >
                                Berikutnya
                            </button>
                        @else
                            <span class="inline-flex min-h-11 items-center rounded-lg border border-neutral-200 px-3.5 py-2 text-sm font-medium text-neutral-400">
                                Berikutnya
                            </span>
                        @endif
                    </div>
                </nav>
            @endif
        @endif
    </section>
</div>
