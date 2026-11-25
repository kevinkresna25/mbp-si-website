<?php

use App\Models\Kabar;
use App\Support\HtmlBersih;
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
        $waktu = $this->kabar->created_at?->setTimezone('Asia/Jakarta');

        if ($waktu === null) {
            return '';
        }

        return $waktu->locale('id')->translatedFormat('j F Y');
    }

    #[Computed]
    public function isiBersih(): string
    {
        return HtmlBersih::dari($this->kabar->isi);
    }

    public function render(): mixed
    {
        if (! $this->kabar->tampil) {
            abort(404);
        }

        return $this->view()
            ->title($this->kabar->judul);
    }
};
?>

@php
    $urlGambar = $kabar->urlGambar();
    $tautanAlbumSah = filled($kabar->tautan_album) && str_starts_with(strtolower($kabar->tautan_album), 'https://');
@endphp

<div class="mx-auto max-w-3xl space-y-8">
    <nav aria-label="Navigasi kembali">
        <a
            href="{{ route('kabar') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-700 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:text-neutral-900 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 4 7 10l6 6"/></svg>
            Kabar
        </a>
    </nav>

    <article class="space-y-8">
        <header class="space-y-2">
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl [overflow-wrap:anywhere]">
                {{ $kabar->judul }}
            </h1>

            @if ($kabar->created_at !== null)
                <p class="text-sm text-neutral-600">
                    <time datetime="{{ $kabar->created_at->setTimezone('Asia/Jakarta')->toIso8601String() }}">
                        {{ $this->tanggalTerbit }}
                    </time>
                </p>
            @endif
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
                    <span class="sr-only">Buka gambar ukuran penuh (buka di tab baru)</span>
                </a>
            </div>
        @endif

        <div class="isi-tulisan border-t border-neutral-200 pt-6">
            {!! $this->isiBersih !!}
        </div>

        @if ($tautanAlbumSah)
            <div class="border-t border-neutral-200 pt-6">
                <a
                    href="{{ $kabar->tautan_album }}"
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
