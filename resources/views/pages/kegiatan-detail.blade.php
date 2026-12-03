<?php

use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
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

    #[Computed]
    public function itemBerikutnya(): ?JadwalItem
    {
        return JadwalKegiatan::berikutnya($this->kegiatan);
    }

    /**
     * @return Collection<int, JadwalItem>
     */
    #[Computed]
    public function daftarItemBerikutnya(): Collection
    {
        if (! $this->kegiatan->rutin) {
            return collect();
        }

        return JadwalKegiatan::daftarBerikutnya($this->kegiatan, 5);
    }

    #[Computed]
    public function sudahBerlangsung(): bool
    {
        if ($this->itemBerikutnya !== null) {
            return false;
        }

        if ($this->kegiatan->rutin && $this->daftarItemBerikutnya->isNotEmpty()) {
            return false;
        }

        return JadwalKegiatan::sudahLewat($this->kegiatan);
    }

    /**
     * Data blok tanggal bertumpuk di header dari jadwal berikutnya yang tidak Libur (atau tanggal terakhir bila sudah lewat).
     *
     * @return array{iso: string, hari: string, tanggal: int, bulan: string}|null
     */
    #[Computed]
    public function blokTanggal(): ?array
    {
        $acuan = $this->tanggalAcuan();
        if ($acuan === null) {
            return null;
        }

        return [
            'iso' => $acuan->format('Y-m-d'),
            'hari' => $this->labelHariBlok($acuan),
            'tanggal' => $acuan->day,
            'bulan' => $acuan->locale('id')->translatedFormat('M'),
        ];
    }

    /**
     * Baris waktu utama dan baris kedua di header detail.
     *
     * @return array{utama: string, sekunder: string, sudah_berlangsung: bool}
     */
    #[Computed]
    public function ringkasanKapan(): array
    {
        $acuan = $this->tanggalAcuan();
        $sudahBerlangsung = $this->sudahBerlangsung;

        if ($sudahBerlangsung) {
            if ($this->kegiatan->rutin) {
                return [
                    'utama' => JadwalKegiatan::kalimat($this->kegiatan),
                    'sekunder' => '',
                    'sudah_berlangsung' => true,
                ];
            }

            $tanggalTeks = $acuan !== null ? JadwalKegiatan::formatTanggalDenganHari($acuan) : '';
            $waktu = $this->waktuTeks($this->kegiatan, null);
            $utama = $tanggalTeks !== '' && $waktu !== null
                ? "{$tanggalTeks} · {$waktu}"
                : ($tanggalTeks !== '' ? $tanggalTeks : ($waktu ?? ''));

            return [
                'utama' => $utama,
                'sekunder' => '',
                'sudah_berlangsung' => true,
            ];
        }

        $waktuMulai = $this->itemBerikutnya?->mulai
            ?? ($this->kegiatan->rutin ? $this->daftarItemBerikutnya->first()?->mulai : null);

        $utama = $this->waktuTeks($this->kegiatan, $waktuMulai) ?? '';
        $sekunder = $this->kegiatan->rutin
            ? JadwalKegiatan::polaHari($this->kegiatan)
            : ($acuan !== null ? JadwalKegiatan::formatTanggalDenganHari($acuan) : '');

        return [
            'utama' => $utama,
            'sekunder' => $sekunder,
            'sudah_berlangsung' => false,
        ];
    }

    /**
     * Menghitung maksimal 5 jadwal mendatang untuk Kegiatan rutin, termasuk yang Libur.
     *
     * @return list<array{tanggal: string, waktu: string, apakah_libur: bool, alasan_libur: ?string, pertama: bool}>
     */
    #[Computed]
    public function jadwalBerikutnya(): array
    {
        if (! $this->kegiatan->rutin) {
            return [];
        }

        $kunciBerikutnya = $this->itemBerikutnya?->mulai->setTimezone('Asia/Jakarta')->format('Y-m-d');

        return $this->daftarItemBerikutnya
            ->map(function (JadwalItem $item) use ($kunciBerikutnya): array {
                $mulaiLokal = $item->mulai->setTimezone('Asia/Jakarta');
                $apakahLibur = $item->libur !== null;
                $tanggalTeks = JadwalKegiatan::formatTanggalDenganHari($mulaiLokal);
                if (JadwalKegiatan::awalanHari($mulaiLokal) === 'Hari ini') {
                    $tanggalTeks = 'Hari ini, '.$tanggalTeks;
                }

                return [
                    'tanggal' => $tanggalTeks,
                    'waktu' => JadwalKegiatan::formatWaktu($item->kegiatan, $mulaiLokal),
                    'apakah_libur' => $apakahLibur,
                    'alasan_libur' => $item->libur?->alasan,
                    'pertama' => ! $apakahLibur
                        && $kunciBerikutnya !== null
                        && $mulaiLokal->format('Y-m-d') === $kunciBerikutnya,
                ];
            })
            ->all();
    }

    /**
     * Data tombol Bagikan untuk Web Share API atau tautan cadangan WhatsApp.
     *
     * @return array{judul: string, teks: string, url: string}
     */
    #[Computed]
    public function dataBagikan(): array
    {
        $judul = trim((string) $this->kegiatan->judul);
        $kapan = $this->ringkasanKapan;
        $acuan = $this->tanggalAcuan();
        $tempat = filled($this->kegiatan->tempat) ? trim((string) $this->kegiatan->tempat) : null;

        $waktu = $kapan['utama'];
        if (! $kapan['sudah_berlangsung'] && $acuan !== null) {
            $tanggalTeks = JadwalKegiatan::formatTanggalDenganHari($acuan);
            $waktu = $waktu !== '' ? "{$tanggalTeks} · {$waktu}" : $tanggalTeks;
        }

        $rincian = implode(', ', array_filter(
            [$waktu, $tempat],
            static fn (?string $bagian): bool => $bagian !== null && $bagian !== '',
        ));

        return [
            'judul' => $judul,
            'teks' => $rincian !== '' ? "{$judul} — {$rincian}" : $judul,
            'url' => route('kegiatan.detail', $this->kegiatan),
        ];
    }

    public function render(): mixed
    {
        if (! $this->kegiatan->tampil) {
            abort(404);
        }

        return $this->view()
            ->title($this->kegiatan->judul);
    }

    private function tanggalAcuan(): ?CarbonImmutable
    {
        if ($this->itemBerikutnya !== null) {
            return $this->itemBerikutnya->mulai->setTimezone('Asia/Jakarta');
        }

        if ($this->kegiatan->rutin) {
            $pertama = $this->daftarItemBerikutnya->first();
            if ($pertama !== null) {
                return $pertama->mulai->setTimezone('Asia/Jakarta');
            }

            $tanggal = $this->kegiatan->sampai ?? $this->kegiatan->mulai;

            return $tanggal !== null
                ? (CarbonImmutable::createFromFormat('!Y-m-d', $tanggal->format('Y-m-d'), 'Asia/Jakarta') ?: null)
                : null;
        }

        $mulai = $this->kegiatan->mulai;

        return $mulai !== null
            ? (CarbonImmutable::createFromFormat('!Y-m-d', $mulai->format('Y-m-d'), 'Asia/Jakarta') ?: null)
            : null;
    }

    private function labelHariBlok(CarbonImmutable $tanggal): string
    {
        if (JadwalKegiatan::awalanHari($tanggal) === 'Hari ini') {
            return 'Hari ini';
        }

        if ($tanggal->dayOfWeekIso === 7) {
            return 'Ahad';
        }

        return $tanggal->locale('id')->translatedFormat('l');
    }

    private function waktuTeks(Kegiatan $kegiatan, ?CarbonImmutable $waktuMulai): ?string
    {
        if ($waktuMulai !== null) {
            return JadwalKegiatan::formatWaktu($kegiatan, $waktuMulai);
        }

        if (is_string($kegiatan->jam) && preg_match('/^([01]?[0-9]|2[0-3]):([0-5][0-9])(?::[0-5][0-9])?$/', trim($kegiatan->jam), $cocok) === 1) {
            $acuan = now('Asia/Jakarta')->toImmutable()->setTime((int) $cocok[1], (int) $cocok[2]);

            return JadwalKegiatan::formatWaktu($kegiatan, $acuan);
        }

        if (filled($kegiatan->badal)) {
            $hasil = JadwalKegiatan::formatWaktu($kegiatan, now('Asia/Jakarta')->toImmutable());
            if (str_starts_with($hasil, "ba'da ")) {
                return $hasil;
            }
        }

        return null;
    }
};
?>

@php
    $urlGambar = $kegiatan->urlGambar();
    $blokTanggal = $this->blokTanggal;
    $kapan = $this->ringkasanKapan;
    $pemateri = JadwalKegiatan::pemateri($kegiatan);
    $tema = filled($kegiatan->tema) ? trim((string) $kegiatan->tema) : null;
    $tempat = filled($kegiatan->tempat) ? trim((string) $kegiatan->tempat) : null;
    $urlPeta = JadwalKegiatan::urlPeta($kegiatan);
    $tautanAlbumSah = filled($kegiatan->tautan_album) && str_starts_with(strtolower($kegiatan->tautan_album), 'https://');
@endphp

<div class="kegiatan-halaman-detail">
    <nav aria-label="Navigasi kembali">
        <a href="{{ route('kegiatan') }}" wire:navigate class="kegiatan-kembali">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            Kegiatan
        </a>
    </nav>

    <article @class(['kegiatan-detail', 'berposter' => $urlGambar !== null])>
        <header @class(['kepala-detail', 'tanpa-tanggal' => $blokTanggal === null])>
            @if ($blokTanggal !== null)
                <div @class(['tumpuk', 'lalu' => $kapan['sudah_berlangsung']])>
                    <time datetime="{{ $blokTanggal['iso'] }}">
                        <span class="h">{{ $blokTanggal['hari'] }}</span>
                        <b class="angka">{{ $blokTanggal['tanggal'] }}</b>
                        <span class="b">{{ $blokTanggal['bulan'] }}</span>
                    </time>
                </div>
            @endif

            <div>
                <p class="jenis">{{ $kegiatan->jenis->label() }}</p>
                <h1>{{ $kegiatan->judul }}</h1>
            </div>

            @if ($kapan['utama'] !== '' || $kapan['sekunder'] !== '' || $kapan['sudah_berlangsung'])
                <div class="kapan">
                    @if ($kapan['utama'] !== '')
                        <p class="w angka">{{ $kapan['utama'] }}</p>
                    @endif
                    @if ($kapan['sudah_berlangsung'])
                        <p class="selesai">Sudah berlangsung</p>
                    @elseif ($kapan['sekunder'] !== '')
                        <p class="p">{{ $kapan['sekunder'] }}</p>
                    @endif
                </div>
            @endif
        </header>

        @if ($pemateri !== null || $tema !== null || $tempat !== null)
            <dl class="info">
                @if ($pemateri !== null)
                    <div>
                        <dt>Pemateri</dt>
                        <dd>{{ $pemateri }}</dd>
                    </div>
                @endif
                @if ($tema !== null)
                    <div>
                        <dt>Tema</dt>
                        <dd>{{ $tema }}</dd>
                    </div>
                @endif
                @if ($tempat !== null)
                    <div>
                        <dt>Tempat</dt>
                        <dd>
                            <span class="kegiatan-tempat-teks">{{ $tempat }}</span>
                            @if ($urlPeta !== null)
                                <a
                                    href="{{ $urlPeta }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="kegiatan-tautan kegiatan-peta"
                                >
                                    Buka di peta<span class="sr-only"> (buka di tab baru)</span>
                                </a>
                            @endif
                        </dd>
                    </div>
                @endif
            </dl>
        @endif

        <div class="aksi">
            <button
                type="button"
                class="kegiatan-pil"
                x-data="bagikan(@js($this->dataBagikan))"
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 8l5-5 5 5"/><path d="M5 13v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6"/></svg>
                Bagikan
            </button>
        </div>

        @if (filled($kegiatan->keterangan))
            <section class="keterangan" aria-labelledby="keterangan-heading">
                <h2 id="keterangan-heading">Keterangan</h2>
                <p class="whitespace-pre-line">{{ $kegiatan->keterangan }}</p>
            </section>
        @endif

        @if ($urlGambar !== null)
            <figure class="poster">
                <a href="{{ $urlGambar }}" target="_blank" rel="noopener noreferrer">
                    <img
                        src="{{ $urlGambar }}"
                        alt=""
                        loading="lazy"
                        class="kegiatan-poster-gambar"
                    >
                    <span class="sr-only">Buka poster ukuran penuh (buka di tab baru)</span>
                </a>
            </figure>
        @endif

        @if ($kegiatan->rutin && $this->jadwalBerikutnya !== [])
            <section class="berikutnya" aria-labelledby="lima-jadwal-heading">
                <h2 id="lima-jadwal-heading">5 jadwal berikutnya</h2>

                <ul>
                    @foreach ($this->jadwalBerikutnya as $index => $baris)
                        <li
                            wire:key="berikutnya-{{ $index }}"
                            @class(['pertama' => $baris['pertama']])
                        >
                            <span class="angka">{{ $baris['tanggal'] }}</span>
                            @if ($baris['apakah_libur'])
                                <span class="libur">Libur</span>
                                @if (filled($baris['alasan_libur']))
                                    <p class="alasan">Alasan: {{ $baris['alasan_libur'] }}</p>
                                @endif
                            @else
                                <span class="w angka">{{ $baris['waktu'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($tautanAlbumSah)
            <p class="album">
                <a
                    href="{{ $kegiatan->tautan_album }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="kegiatan-tautan"
                >
                    Buka album foto<span class="sr-only"> (buka di tab baru)</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </a>
            </p>
        @endif
    </article>
</div>
