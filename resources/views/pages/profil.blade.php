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
};
?>

@php
    $profil = $this->profil;
    $adaVisi = ! HtmlBersih::kosong($this->visiBersih);
    $adaMisi = ! HtmlBersih::kosong($this->misiBersih);
    $adaSejarah = ! HtmlBersih::kosong($this->sejarahBersih);

    $angka = [];
    if ($profil['tahun_berdiri'] !== null) {
        $angka[] = ['label' => 'Berdiri', 'nilai' => (string) $profil['tahun_berdiri'], 'satuan' => ''];
    }
    if ($profil['luas_tanah_m2'] !== null) {
        $angka[] = ['label' => 'Luas tanah', 'nilai' => number_format($profil['luas_tanah_m2'], 0, ',', '.'), 'satuan' => 'm²'];
    }
    if ($profil['luas_bangunan_m2'] !== null) {
        $angka[] = ['label' => 'Luas bangunan', 'nilai' => number_format($profil['luas_bangunan_m2'], 0, ',', '.'), 'satuan' => 'm²'];
    }

    $baris = [];
    if (count($angka) === 1) {
        $satu = $angka[0];
        $baris[] = [
            'label' => $satu['label'],
            'nilai' => $satu['satuan'] !== '' ? $satu['nilai'].' '.$satu['satuan'] : $satu['nilai'],
        ];
    }
    if (filled($profil['status_tanah'])) {
        $baris[] = ['label' => 'Status tanah', 'nilai' => $profil['status_tanah']];
    }

    $adaFakta = count($angka) >= 2 || $baris !== [];
    $adaAlamat = filled($profil['alamat']);
    $petaSah = filled($profil['tautan_peta']) && ProfilMasjid::tautanPetaSah($profil['tautan_peta']);
    $adaBarisAlamat = $adaAlamat || $petaSah;
    $adaBarisKontak = Route::has('kontak');
    $adaLokasi = $adaBarisAlamat || $adaBarisKontak;
@endphp

<div class="profil">
    <header class="profil-judul">
        <h1>Profil</h1>
        @if (Route::has('struktur'))
            <a href="{{ route('struktur') }}" wire:navigate class="profil-tautan">
                Struktur
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a>
        @endif
    </header>

    @if ($adaVisi)
        <figure class="profil-visi">
            <blockquote>{!! $this->visiBersih !!}</blockquote>
            <figcaption>Visi {{ config('masjid.nama') }}</figcaption>
        </figure>
    @endif

    @if ($adaFakta || $adaLokasi)
        <div class="profil-samping">
            @if ($adaFakta)
                <section class="profil-fakta" aria-label="Fakta masjid">
                    @if (count($angka) >= 2)
                        <dl class="profil-angka" style="--n: {{ count($angka) }}">
                            @foreach ($angka as $item)
                                <div>
                                    <dt>{{ $item['label'] }}</dt>
                                    @if ($item['satuan'] !== '')
                                        <dd class="angka">{{ $item['nilai'] }}<small>{{ $item['satuan'] }}</small></dd>
                                    @else
                                        <dd class="angka">{{ $item['nilai'] }}</dd>
                                    @endif
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($baris !== [])
                        <dl class="profil-baris">
                            @foreach ($baris as $item)
                                <div>
                                    <dt>{{ $item['label'] }}</dt>
                                    <dd>{{ $item['nilai'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </section>
            @endif

            @if ($adaLokasi)
                <section class="profil-lokasi" aria-labelledby="profil-lokasi-heading">
                    <h2 id="profil-lokasi-heading">Lokasi dan kontak</h2>
                    <ul class="profil-kontak">
                        @if ($adaBarisAlamat)
                            @if ($petaSah)
                                <li>
                                    <a href="{{ $profil['tautan_peta'] }}" target="_blank" rel="noopener noreferrer">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                        @if ($adaAlamat)
                                            <span class="profil-kontak-isi">
                                                <b>{{ $profil['alamat'] }}</b>
                                                <span>Buka di Google Maps<span class="sr-only"> (buka di tab baru)</span></span>
                                            </span>
                                        @else
                                            <span class="profil-kontak-isi">
                                                <b>Buka di Google Maps</b>
                                            </span>
                                            <span class="sr-only"> (buka di tab baru)</span>
                                        @endif
                                        <svg class="profil-keluar" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                                    </a>
                                </li>
                            @else
                                <li>
                                    <div>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                                        <span class="profil-kontak-isi">
                                            <b>{{ $profil['alamat'] }}</b>
                                        </span>
                                    </div>
                                </li>
                            @endif
                        @endif

                        @if ($adaBarisKontak)
                            <li>
                                <a href="{{ route('kontak') }}" wire:navigate>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9.5h8M8 12.5h5"/></svg>
                                    <span class="profil-kontak-isi">
                                        <b>Hubungi pengurus</b>
                                        <span>WhatsApp, email, atau kirim pesan</span>
                                    </span>
                                    <svg class="profil-keluar" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                                </a>
                            </li>
                        @endif
                    </ul>
                </section>
            @endif
        </div>
    @endif

    @if ($adaMisi)
        <section class="profil-misi" aria-labelledby="profil-misi-heading">
            <h2 id="profil-misi-heading">Misi</h2>
            <div class="isi-tulisan">{!! $this->misiBersih !!}</div>
        </section>
    @endif

    @if ($adaSejarah)
        <section class="profil-sejarah" aria-labelledby="profil-sejarah-heading">
            <h2 id="profil-sejarah-heading">Sejarah</h2>
            <div class="isi-tulisan">{!! $this->sejarahBersih !!}</div>
        </section>
    @endif
</div>
