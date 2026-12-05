<?php

use App\Models\Kabar;
use App\Support\HtmlBersih;
use App\Support\JadwalKegiatan;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public Kabar $kabar;

    public function mount(Kabar $kabar): void
    {
        if (! $kabar->tampil) {
            abort(404);
        }

        $this->kabar = $kabar;
    }

    #[Computed]
    public function tanggalTerbit(): string
    {
        $waktu = $this->kabar->created_at?->copy()->setTimezone('Asia/Jakarta');

        if ($waktu === null) {
            return '';
        }

        return JadwalKegiatan::formatTanggalDenganHari($waktu);
    }

    #[Computed]
    public function isiBersih(): string
    {
        return HtmlBersih::dari($this->kabar->isi);
    }

    /**
     * @return Collection<int, Kabar>
     */
    #[Computed]
    public function kabarLainnya(): Collection
    {
        return Kabar::tampil()
            ->whereKeyNot($this->kabar->getKey())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }

    /**
     * @return array{judul: string, teks: string, url: string, cadangan: string}
     */
    #[Computed]
    public function dataBagikan(): array
    {
        $judul = trim((string) $this->kabar->judul);

        return [
            'judul' => $judul,
            'teks' => 'Kabar '.config('masjid.nama').': '.$judul,
            'url' => route('kabar.detail', $this->kabar),
            'cadangan' => 'salin',
        ];
    }

    public function render(): mixed
    {
        if (! $this->kabar->tampil) {
            abort(404);
        }

        return $this->view()
            ->title($this->kabar->judul)
            ->layoutData([
                'og' => [
                    'judul' => $this->kabar->judul,
                    'deskripsi' => $this->kabar->kalimatPertama() ?: 'Kabar terbaru dari '.config('masjid.nama').'.',
                    'gambar' => $this->kabar->urlGambar() ?? asset('images/logo-mbp.webp'),
                    'url' => route('kabar.detail', $this->kabar),
                ],
            ]);
    }
};
?>

@php
    $urlGambar = $kabar->urlGambar();
    $waktuTerbit = $kabar->created_at?->copy()->setTimezone('Asia/Jakarta');
    $tautanAlbumSah = filled($kabar->tautan_album) && str_starts_with(strtolower($kabar->tautan_album), 'https://');
    $kabarLainnya = $this->kabarLainnya;
@endphp

<div class="kabar-detail">
    <div class="kabar-susun">
        <article class="kabar-artikel">
            <nav aria-label="Navigasi kembali">
                <a href="{{ route('kabar') }}" wire:navigate class="kabar-kembali">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 4 7 10l6 6"/></svg>
                    Kabar
                </a>
            </nav>

            <h1>{{ $kabar->judul }}</h1>

            @if ($waktuTerbit !== null)
                <p class="kabar-tanggal">
                    <time datetime="{{ $waktuTerbit->toIso8601String() }}">{{ $this->tanggalTerbit }}</time>
                </p>
            @endif

            <div class="kabar-bagikan" x-data="bagikan(@js($this->dataBagikan))">
                <button type="button" class="pil" data-bagikan>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/></svg>
                    Bagikan
                </button>
                <span class="kabar-bagikan-status" role="status" x-text="status"></span>
            </div>

            @if ($urlGambar !== null)
                <div class="kabar-foto" x-data>
                    <a
                        href="{{ $urlGambar }}"
                        class="kabar-foto-buka"
                        aria-label="Lihat foto layar penuh"
                        x-on:click.prevent="$refs.dialog.showModal()"
                    >
                        <img
                            src="{{ $urlGambar }}"
                            alt=""
                            loading="lazy"
                        >
                    </a>

                    <dialog
                        x-ref="dialog"
                        class="kabar-dialog"
                        aria-label="Foto kabar: {{ $kabar->judul }}"
                        x-on:click="if ($event.target === $el) $el.close()"
                    >
                        <img src="{{ $urlGambar }}" alt="" loading="lazy">
                        <button
                            type="button"
                            class="kabar-dialog-tutup"
                            x-on:click="$refs.dialog.close()"
                        >
                            Tutup
                        </button>
                    </dialog>
                </div>
            @endif

            <div class="isi-tulisan">
                {!! $this->isiBersih !!}
            </div>

            @if ($tautanAlbumSah)
                <p class="kabar-album">
                    <a
                        href="{{ $kabar->tautan_album }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="pil"
                    >
                        Buka album foto<span class="sr-only"> (buka di tab baru)</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
                    </a>
                </p>
            @endif
        </article>

        @if ($kabarLainnya->isNotEmpty())
            <aside class="kabar-lainnya" aria-labelledby="kabar-lainnya-judul">
                <h2 id="kabar-lainnya-judul">Kabar lainnya</h2>
                <ul class="kabar-daftar">
                    @foreach ($kabarLainnya as $item)
                        <li wire:key="kabar-lainnya-{{ $item->id }}">
                            <x-kabar-baris :kabar="$item" tingkat="h3" :dengan-tahun="true" />
                        </li>
                    @endforeach
                </ul>
                <a class="kabar-tautan" href="{{ route('kabar') }}" wire:navigate>
                    Semua kabar
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </a>
            </aside>
        @endif
    </div>
</div>
