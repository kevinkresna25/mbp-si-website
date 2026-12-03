<?php

use App\Support\HtmlBersih;
use App\Support\ProfilMasjid;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profil')] class extends Component
{
    /**
     * @return array{
     *     alamat: ?string,
     *     tahun_berdiri: ?int,
     *     luas_tanah_m2: ?int,
     *     luas_bangunan_m2: ?int,
     *     status_tanah: ?string,
     *     sejarah: ?string,
     *     visi: ?string,
     *     misi: ?string,
     *     tautan_peta: ?string,
     *     no_wa: ?string,
     *     email: ?string,
     * }
     */
    #[Computed]
    public function profil(): array
    {
        return ProfilMasjid::ambil();
    }

    #[Computed]
    public function sejarahBersih(): string
    {
        return HtmlBersih::dari($this->profil['sejarah']);
    }

    #[Computed]
    public function visiBersih(): string
    {
        return HtmlBersih::dari($this->profil['visi']);
    }

    #[Computed]
    public function misiBersih(): string
    {
        return HtmlBersih::dari($this->profil['misi']);
    }

    #[Computed]
    public function nomorWaMe(): ?string
    {
        return ProfilMasjid::nomorWaMe();
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $tautanGaris = 'inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]';
    $profil = $this->profil;
    $adaFakta = filled($profil['alamat'])
        || $profil['tahun_berdiri'] !== null
        || $profil['luas_tanah_m2'] !== null
        || $profil['luas_bangunan_m2'] !== null
        || filled($profil['status_tanah']);
    $adaSejarah = ! HtmlBersih::kosong($this->sejarahBersih);
    $adaVisi = ! HtmlBersih::kosong($this->visiBersih);
    $adaMisi = ! HtmlBersih::kosong($this->misiBersih);
    $petaSah = filled($profil['tautan_peta']) && ProfilMasjid::tautanPetaSah($profil['tautan_peta']);
    $adaWa = filled($profil['no_wa']) && $this->nomorWaMe !== null;
    $adaEmail = filled($profil['email']);
    $adaLokasiKontak = $petaSah || $adaWa || $adaEmail;
    $adaTautanLain = Route::has('struktur') || Route::has('kontak');
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Profil {{ config('masjid.nama') }}
        </h1>
    </header>

    @if ($adaFakta)
        <dl class="divide-y divide-neutral-200 border-y border-neutral-200">
            @if (filled($profil['alamat']))
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Alamat</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0 [overflow-wrap:anywhere]">{{ $profil['alamat'] }}</dd>
                </div>
            @endif

            @if ($profil['tahun_berdiri'] !== null)
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Tahun Berdiri</dt>
                    <dd class="mt-1 text-neutral-900 tabular-nums sm:col-span-2 sm:mt-0">{{ $profil['tahun_berdiri'] }}</dd>
                </div>
            @endif

            @if ($profil['luas_tanah_m2'] !== null)
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Luas Tanah</dt>
                    <dd class="mt-1 text-neutral-900 tabular-nums sm:col-span-2 sm:mt-0">{{ $profil['luas_tanah_m2'] }} m²</dd>
                </div>
            @endif

            @if ($profil['luas_bangunan_m2'] !== null)
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Luas Bangunan</dt>
                    <dd class="mt-1 text-neutral-900 tabular-nums sm:col-span-2 sm:mt-0">{{ $profil['luas_bangunan_m2'] }} m²</dd>
                </div>
            @endif

            @if (filled($profil['status_tanah']))
                <div class="py-4 sm:grid sm:grid-cols-3 sm:gap-4">
                    <dt class="text-sm font-medium text-neutral-600">Status Tanah</dt>
                    <dd class="mt-1 text-neutral-900 sm:col-span-2 sm:mt-0 [overflow-wrap:anywhere]">{{ $profil['status_tanah'] }}</dd>
                </div>
            @endif
        </dl>
    @endif

    @if ($adaSejarah)
        <section aria-labelledby="sejarah-heading" class="space-y-4">
            <h2 id="sejarah-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Sejarah
            </h2>
            <div class="isi-tulisan border-y border-neutral-200 py-5">
                {!! $this->sejarahBersih !!}
            </div>
        </section>
    @endif

    @if ($adaVisi)
        <section aria-labelledby="visi-heading" class="space-y-4">
            <h2 id="visi-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Visi
            </h2>
            <div class="isi-tulisan border-y border-neutral-200 py-5">
                {!! $this->visiBersih !!}
            </div>
        </section>
    @endif

    @if ($adaMisi)
        <section aria-labelledby="misi-heading" class="space-y-4">
            <h2 id="misi-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Misi
            </h2>
            <div class="isi-tulisan border-y border-neutral-200 py-5">
                {!! $this->misiBersih !!}
            </div>
        </section>
    @endif

    @if ($adaLokasiKontak)
        <section aria-labelledby="lokasi-kontak-heading" class="space-y-4">
            <h2 id="lokasi-kontak-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Lokasi dan Kontak
            </h2>

            @if ($adaWa || $adaEmail)
                <dl class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @if ($adaWa)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:items-center sm:gap-4">
                            <dt class="text-sm font-medium text-neutral-600">WhatsApp</dt>
                            <dd class="mt-1 sm:col-span-2 sm:mt-0">
                                <a
                                    href="https://wa.me/{{ $this->nomorWaMe }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="{{ $tautanGaris }}"
                                >
                                    <span>{{ $profil['no_wa'] }}</span>
                                    <span class="sr-only"> (buka di tab baru)</span>
                                    <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                                </a>
                            </dd>
                        </div>
                    @endif

                    @if ($adaEmail)
                        <div class="py-4 sm:grid sm:grid-cols-3 sm:items-center sm:gap-4">
                            <dt class="text-sm font-medium text-neutral-600">Email</dt>
                            <dd class="mt-1 sm:col-span-2 sm:mt-0">
                                <a
                                    href="mailto:{{ $profil['email'] }}"
                                    class="{{ $tautanGaris }}"
                                >
                                    {{ $profil['email'] }}
                                </a>
                            </dd>
                        </div>
                    @endif
                </dl>
            @endif

            @if ($petaSah)
                <div>
                    <a
                        href="{{ $profil['tautan_peta'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="{{ $tautanGaris }}"
                    >
                        <span>Buka di Google Maps</span>
                        <span class="sr-only"> (buka di tab baru)</span>
                        <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                    </a>
                </div>
            @endif
        </section>
    @endif

    @if ($adaTautanLain)
        <nav aria-label="Tautan terkait profil" class="border-t border-neutral-200 pt-6">
            <ul class="flex flex-wrap gap-x-6 gap-y-2">
                @if (Route::has('struktur'))
                    <li>
                        <a href="{{ route('struktur') }}" wire:navigate class="{{ $tautanGaris }}">
                            Struktur Organisasi
                            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
                        </a>
                    </li>
                @endif

                @if (Route::has('kontak'))
                    <li>
                        <a href="{{ route('kontak') }}" wire:navigate class="{{ $tautanGaris }}">
                            Kontak
                            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 4l6 6-6 6"/></svg>
                        </a>
                    </li>
                @endif
            </ul>
        </nav>
    @endif
</div>
