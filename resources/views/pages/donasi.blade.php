<?php

use App\Filament\Pages\Dasbor\Sedekah;
use App\Models\Kampanye;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Infaq dan Donasi')] class extends Component
{
    /**
     * @return Collection<int, array{model: Kampanye, terkumpul: int, tercapai: bool, persen: int, jamaah: int}>
     */
    #[Computed]
    public function daftarKampanye(): Collection
    {
        return Kampanye::tampil()
            ->get()
            ->map(function (Kampanye $kampanye): array {
                $terkumpul = $kampanye->terkumpul();

                return [
                    'model' => $kampanye,
                    'terkumpul' => $terkumpul,
                    'tercapai' => $kampanye->tercapai($terkumpul),
                    'persen' => $kampanye->persen($terkumpul),
                    'jamaah' => $kampanye->jumlahJamaah(),
                ];
            });
    }
};
?>

@php
    $daftar = $this->daftarKampanye;
    $utama = $daftar->first();
    $lain = $daftar->slice(1)->values();
@endphp

<div class="donasi">
    <div class="donasi-judul">
        <h1>Infaq dan Donasi</h1>
    </div>

    <div @class(['donasi-susun', 'donasi-tanpa' => $utama === null])>
        @if ($utama !== null)
            @php
                $kampanyeUtama = $utama['model'];
            @endphp
            <article class="donasi-cerita" aria-labelledby="donasi-utama-judul">
                @if (filled($kampanyeUtama->gambar))
                    <img
                        src="{{ route('donasi.kampanye.gambar', $kampanyeUtama) }}"
                        alt="{{ $kampanyeUtama->judul }}"
                    >
                @endif

                <h2 id="donasi-utama-judul">{{ $kampanyeUtama->judul }}</h2>

                @if (filled($kampanyeUtama->keterangan))
                    <p>{{ $kampanyeUtama->keterangan }}</p>
                @endif
            </article>

            <section class="sedekah donasi-pita" aria-label="Sedekah untuk {{ $kampanyeUtama->judul }}">
                <dl class="donasi-angka">
                    <div class="donasi-angka-utama">
                        <dt>Terkumpul</dt>
                        <dd>{{ Rupiah::format($utama['terkumpul']) }}</dd>
                    </div>
                    <div class="donasi-angka-sekunder">
                        <dt>Target</dt>
                        <dd>{{ Rupiah::format($kampanyeUtama->target) }}</dd>
                    </div>
                    <div class="donasi-angka-sekunder">
                        <dt>Jamaah</dt>
                        <dd>{{ $utama['jamaah'] }}</dd>
                    </div>
                </dl>

                <div
                    class="progres-jalur"
                    role="progressbar"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="{{ $utama['persen'] }}"
                    aria-valuetext="{{ Rupiah::format($utama['terkumpul']) }} dari {{ Rupiah::format($kampanyeUtama->target) }}{{ $utama['tercapai'] ? ' · Target tercapai' : '' }}"
                    aria-label="Progres {{ $kampanyeUtama->judul }}"
                >
                    <div class="progres-isi" style="width: {{ $utama['persen'] }}%"></div>
                </div>

                @if ($kampanyeUtama->selesai !== null)
                    <p class="donasi-sampai">Sampai {{ $kampanyeUtama->selesai->locale('id')->translatedFormat('j F Y') }}</p>
                @endif

                @if ($utama['tercapai'])
                    <p class="donasi-tercapai">Target tercapai, alhamdulillah.</p>
                @endif

                <a href="{{ Sedekah::getUrl() }}" class="tombol">Sedekah sekarang</a>

                @guest
                    <p class="catatan">Masuk dengan akun Google dulu.</p>
                @endguest

                <p class="donasi-diperbarui">Angka diperbarui setiap ada sedekah tercatat.</p>
            </section>
        @else
            <section class="sedekah donasi-pita" aria-labelledby="donasi-infaq-judul">
                <h2 id="donasi-infaq-judul">Infaq untuk masjid</h2>
                <p class="donasi-ajak">Tujuan sedekah Anda pilih di langkah berikutnya.</p>
                <a href="{{ Sedekah::getUrl() }}" class="tombol">Sedekah sekarang</a>

                @guest
                    <p class="catatan">Masuk dengan akun Google dulu.</p>
                @endguest
            </section>
        @endif

        @if ($lain->isNotEmpty())
            <section class="donasi-bagian donasi-lain" aria-labelledby="donasi-lain-judul">
                <h2 id="donasi-lain-judul">Kampanye lain</h2>

                <ul>
                    @foreach ($lain as $item)
                        @php
                            $kampanye = $item['model'];
                        @endphp
                        <li wire:key="donasi-kampanye-{{ $kampanye->id }}">
                            <div>
                                <h3>{{ $kampanye->judul }}</h3>

                                <div
                                    class="progres-jalur"
                                    role="progressbar"
                                    aria-valuemin="0"
                                    aria-valuemax="100"
                                    aria-valuenow="{{ $item['persen'] }}"
                                    aria-valuetext="{{ Rupiah::format($item['terkumpul']) }} dari {{ Rupiah::format($kampanye->target) }}{{ $item['tercapai'] ? ' · Target tercapai' : '' }}"
                                    aria-label="Progres {{ $kampanye->judul }}"
                                >
                                    <div class="progres-isi" style="width: {{ $item['persen'] }}%"></div>
                                </div>

                                <p class="donasi-lain-angka">
                                    <b>{{ Rupiah::format($item['terkumpul']) }}</b> dari {{ Rupiah::format($kampanye->target) }} · {{ $item['jamaah'] }} jamaah
                                    @if ($item['tercapai'])
                                        · <strong>Target tercapai</strong>
                                    @endif
                                </p>
                            </div>

                            @if (filled($kampanye->gambar))
                                <img
                                    src="{{ route('donasi.kampanye.gambar', $kampanye) }}"
                                    alt=""
                                    loading="lazy"
                                >
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <nav class="donasi-bagian" aria-labelledby="donasi-terbuka-judul">
            <h2 id="donasi-terbuka-judul">Laporan terbuka</h2>

            <a href="{{ route('keuangan') }}" wire:navigate class="donasi-baris">
                <div>
                    <b>Laporan keuangan</b>
                    <span>Pemasukan dan pengeluaran masjid tiap bulan.</span>
                </div>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M9 6l6 6-6 6" />
                </svg>
            </a>

            <a href="{{ route('donatur') }}" wire:navigate class="donasi-baris">
                <div>
                    <b>Daftar donatur</b>
                    <span>Jamaah yang sudah bersedekah.</span>
                </div>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <path d="M9 6l6 6-6 6" />
                </svg>
            </a>
        </nav>
    </div>
</div>
