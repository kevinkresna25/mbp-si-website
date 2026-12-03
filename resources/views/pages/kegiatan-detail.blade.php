<?php

use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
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

        return JadwalKegiatan::daftarBerikutnya($this->kegiatan, 5)
            ->map(fn (JadwalItem $item): array => [
                'tanggal' => JadwalKegiatan::formatTanggalDenganHari($item->mulai),
                'waktu' => JadwalKegiatan::formatWaktu($item->kegiatan, $item->mulai, denganPukul: true),
                'apakah_libur' => $item->libur !== null,
                'alasan_libur' => $item->libur?->alasan,
            ])
            ->all();
    }

    public function render(): mixed
    {
        if (! $this->kegiatan->tampil) {
            abort(404);
        }

        return $this->view()
            ->title($this->kegiatan->judul);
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
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl [overflow-wrap:anywhere]">
                {{ $kegiatan->judul }}
            </h1>
        </header>

        @if ($urlGambar !== null)
            <div>
                <a
                    href="{{ $urlGambar }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-block max-w-full rounded-lg focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    <img
                        src="{{ $urlGambar }}"
                        alt=""
                        loading="lazy"
                        class="block max-h-[80vh] w-auto max-w-full rounded-lg border border-neutral-200 bg-neutral-100 object-contain"
                    >
                    <span class="sr-only">Buka poster ukuran penuh (buka di tab baru)</span>
                </a>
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
                                        @if ($baris['apakah_libur'])
                                            <span class="inline-flex items-center rounded-md border border-neutral-400 bg-white px-2.5 py-0.5 text-sm font-semibold text-neutral-900">
                                                Libur
                                            </span>
                                        @else
                                            <span class="text-neutral-700 tabular-nums">{{ $baris['waktu'] }}</span>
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
