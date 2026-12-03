<?php

use App\Models\Kegiatan;
use App\Support\JadwalItem;
use App\Support\JadwalKegiatan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kegiatan')] class extends Component
{
    use WithPagination {
        setPage as private baseSetPage;
    }

    public function setPage(mixed $page, string $pageName = 'page'): void
    {
        $sebelum = $this->getPage($pageName);
        $this->baseSetPage($page, $pageName);

        if ($this->getPage($pageName) !== $sebelum) {
            $this->js("document.getElementById('sudah-lewat-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
        }
    }

    /**
     * Agenda ringkas 30 hari ke depan dikelompokkan per tanggal.
     *
     * @return Collection<int, array{
     *     tanggal_kunci: string,
     *     tanggal_angka: int,
     *     hari_label: string,
     *     tanggal_label: string,
     *     kini: bool,
     *     besok: bool,
     *     bulan_label: ?string,
     *     items: Collection<int, JadwalItem>,
     * }>
     */
    #[Computed]
    public function agenda(): Collection
    {
        $bulanTerakhir = now('Asia/Jakarta')->format('Y-m');

        return JadwalKegiatan::agenda()
            ->groupBy(fn (JadwalItem $item): string => $item->mulai->setTimezone('Asia/Jakarta')->format('Y-m-d'))
            ->map(function (Collection $grup, string $kunci) use (&$bulanTerakhir): array {
                /** @var JadwalItem $pertama */
                $pertama = $grup->first();
                $mulaiLokal = $pertama->mulai->setTimezone('Asia/Jakarta');
                $bulanKunci = $mulaiLokal->format('Y-m');
                $labelBulan = null;

                if ($bulanKunci !== $bulanTerakhir) {
                    $bulanTerakhir = $bulanKunci;
                    $labelBulan = $mulaiLokal->locale('id')->translatedFormat('F Y');
                }

                $awalanHari = JadwalKegiatan::awalanHari($mulaiLokal);

                return [
                    'tanggal_kunci' => $kunci,
                    'tanggal_angka' => $mulaiLokal->day,
                    'hari_label' => $awalanHari ?? $mulaiLokal->locale('id')->translatedFormat('D'),
                    'tanggal_label' => JadwalKegiatan::formatTanggalDenganHari($mulaiLokal),
                    'kini' => $awalanHari === 'Hari ini',
                    'besok' => $awalanHari === 'Besok',
                    'bulan_label' => $labelBulan,
                    'items' => $grup->values(),
                ];
            })
            ->values();
    }

    /**
     * Daftar Kegiatan rutin yang masih aktif, urut kemunculan berikutnya.
     *
     * @return Collection<int, Kegiatan>
     */
    #[Computed]
    public function kegiatanRutin(): Collection
    {
        $sekarang = now('Asia/Jakarta')->toImmutable();
        $kemarin = $sekarang->subDay()->toDateString();
        $batasLibur = $sekarang->addDays(366)->toDateString();

        $aktif = Kegiatan::tampil()
            ->with([
                'libur' => fn (HasMany $query) => $query->whereBetween('tanggal', [$kemarin, $batasLibur]),
            ])
            ->where('rutin', true)
            ->where(function (Builder $query) use ($kemarin): void {
                $query->whereNull('sampai')
                    ->orWhere('sampai', '>=', $kemarin);
            })
            ->orderBy('judul')
            ->orderBy('id')
            ->get()
            ->reject(fn (Kegiatan $kegiatan): bool => JadwalKegiatan::sudahLewat($kegiatan))
            ->values();

        return JadwalKegiatan::urutRutin($aktif);
    }

    /**
     * Arsip Kegiatan sekali maupun rutin yang sudah lewat, terbaru dulu.
     *
     * @return LengthAwarePaginator<int, Kegiatan>
     */
    #[Computed]
    public function sudahLewat(): LengthAwarePaginator
    {
        $sekarang = now('Asia/Jakarta');
        $hariIni = $sekarang->toDateString();
        $kemarin = $sekarang->subDay()->toDateString();

        $lewatPerluCekIds = Kegiatan::tampil()
            ->where(function (Builder $query) use ($kemarin, $hariIni): void {
                $query->where(fn (Builder $q) => $q->where('rutin', false)->whereBetween('mulai', [$kemarin, $hariIni]))
                    ->orWhere(fn (Builder $q) => $q->where('rutin', true)->whereNotNull('sampai')->where('sampai', '>=', $kemarin));
            })
            ->get()
            ->filter(fn (Kegiatan $kegiatan): bool => JadwalKegiatan::sudahLewat($kegiatan))
            ->pluck('id')
            ->all();

        $query = Kegiatan::tampil()
            ->where(function (Builder $query) use ($kemarin, $lewatPerluCekIds): void {
                $query->where(fn (Builder $q) => $q->where('rutin', false)->where('mulai', '<', $kemarin))
                    ->orWhere(fn (Builder $q) => $q->where('rutin', true)->whereNotNull('sampai')->where('sampai', '<', $kemarin));

                if ($lewatPerluCekIds !== []) {
                    $query->orWhereIn('id', $lewatPerluCekIds);
                }
            })
            ->orderByRaw('COALESCE(sampai, mulai) DESC')
            ->orderByDesc('jam')
            ->orderByDesc('id');

        $hasil = $query->paginate(12);
        if ($hasil->currentPage() > $hasil->lastPage()) {
            $this->baseSetPage($hasil->lastPage());
            $hasil = $query->paginate(12, page: $hasil->lastPage());
        }

        return $hasil;
    }

    /**
     * Arsip halaman berjalan dikelompokkan per bulan COALESCE(sampai, mulai).
     *
     * @return Collection<int, array{bulan_kunci: string, bulan_label: string, items: Collection<int, Kegiatan>}>
     */
    #[Computed]
    public function sudahLewatPerBulan(): Collection
    {
        return $this->sudahLewat
            ->getCollection()
            ->groupBy(function (Kegiatan $kegiatan): string {
                $tanggal = $kegiatan->sampai ?? $kegiatan->mulai;

                return $tanggal !== null ? $tanggal->format('Y-m') : 'lainnya';
            })
            ->map(function (Collection $grup, string $kunci): array {
                /** @var Kegiatan $pertama */
                $pertama = $grup->first();
                $tanggal = $pertama->sampai ?? $pertama->mulai;

                return [
                    'bulan_kunci' => $kunci,
                    'bulan_label' => $tanggal !== null
                        ? $tanggal->locale('id')->translatedFormat('F Y')
                        : '',
                    'items' => $grup->values(),
                ];
            })
            ->values();
    }
};
?>

<div class="kegiatan">
    <header class="kegiatan-judul">
        <h1>Kegiatan</h1>

        <a href="{{ route('galeri') }}" wire:navigate class="kegiatan-tautan">
            Galeri
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
        </a>
    </header>

    <div class="kegiatan-susun">
        <section class="kegiatan-bagian" aria-labelledby="agenda-heading">
            <h2 id="agenda-heading">Agenda <span>30 hari ke depan</span></h2>

            @if ($this->agenda->isEmpty())
                <p class="kegiatan-kosong">Belum ada kegiatan dalam 30 hari ke depan.</p>
            @else
                <ol class="kegiatan-agenda kegiatan-muncul">
                    @foreach ($this->agenda as $grup)
                        @if ($grup['bulan_label'] !== null)
                            <li wire:key="bulan-{{ $grup['tanggal_kunci'] }}" class="bulan-label" style="--i: {{ $loop->index }}">{{ $grup['bulan_label'] }}</li>
                        @endif

                        <li
                            wire:key="grup-{{ $grup['tanggal_kunci'] }}"
                            @class([
                                'hari',
                                'kini' => $grup['kini'],
                                'besok' => $grup['besok'],
                            ])
                            style="--i: {{ $loop->index }}"
                            @if ($grup['kini']) aria-current="date" @endif
                        >
                            <span class="kegiatan-titik" aria-hidden="true"></span>

                            <div class="tgl">
                                <b class="angka">{{ $grup['tanggal_angka'] }}</b>
                                <span>{{ $grup['hari_label'] }}</span>
                            </div>

                            <ul aria-label="{{ $grup['tanggal_label'] }}">
                                @foreach ($grup['items'] as $item)
                                    @php
                                        $kegiatan = $item->kegiatan;
                                        $pemateri = JadwalKegiatan::pemateri($kegiatan);
                                        $tempat = JadwalKegiatan::tempatLuarMasjid($kegiatan);
                                    @endphp
                                    <li wire:key="agenda-{{ $grup['tanggal_kunci'] }}-{{ $kegiatan->id }}" class="acara">
                                        <h3>
                                            <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate>{{ JadwalKegiatan::judulDenganTema($kegiatan) }}</a>
                                        </h3>

                                        <p class="meta">
                                            @if ($item->libur !== null)
                                                <span class="libur">Libur</span>
                                            @else
                                                <span class="kegiatan-waktu angka">{{ JadwalKegiatan::formatWaktu($kegiatan, $item->mulai) }}</span>
                                            @endif
                                            @if ($pemateri !== null)
                                                <span class="pemateri">{{ $pemateri }}</span>
                                            @endif
                                            @if ($tempat !== null)
                                                <span>{{ $tempat }}</span>
                                            @endif
                                        </p>

                                        @if ($item->libur !== null && filled($item->libur->alasan))
                                            <p class="alasan">Alasan: {{ $item->libur->alasan }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="kegiatan-bagian kegiatan-rutin" aria-labelledby="kegiatan-rutin-heading">
            <h2 id="kegiatan-rutin-heading">Kegiatan rutin</h2>

            @if ($this->kegiatanRutin->isEmpty())
                <p class="kegiatan-kosong">Belum ada kegiatan rutin.</p>
            @else
                <ul class="kegiatan-daftar">
                    @foreach ($this->kegiatanRutin as $kegiatan)
                        @php
                            $kalimat = JadwalKegiatan::kalimat($kegiatan);
                            $pemateri = JadwalKegiatan::pemateri($kegiatan);
                            $tempat = JadwalKegiatan::tempatLuarMasjid($kegiatan);
                        @endphp
                        <li wire:key="rutin-{{ $kegiatan->id }}">
                            <h3>
                                <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate>{{ $kegiatan->judul }}</a>
                            </h3>

                            @if ($kalimat !== '')
                                <p class="kegiatan-pola">{{ $kalimat }}</p>
                            @endif

                            @if ($pemateri !== null || $tempat !== null)
                                <p class="meta">
                                    @if ($pemateri !== null)
                                        <span class="pemateri">{{ $pemateri }}</span>
                                    @endif
                                    @if ($tempat !== null)
                                        <span>{{ $tempat }}</span>
                                    @endif
                                </p>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="kegiatan-bagian kegiatan-lewat" aria-labelledby="sudah-lewat-heading">
        <h2 id="sudah-lewat-heading" class="scroll-mt-6">Sudah lewat</h2>

        @if ($this->sudahLewat->isEmpty())
            <p class="kegiatan-kosong">Belum ada kegiatan yang sudah lewat.</p>
        @else
            <div class="kegiatan-lewat-daftar">
                @foreach ($this->sudahLewatPerBulan as $grup)
                    <div wire:key="lewat-bulan-{{ $grup['bulan_kunci'] }}" class="kegiatan-kelompok">
                        @if ($grup['bulan_label'] !== '')
                            <h3 class="kegiatan-lewat-bulan">{{ $grup['bulan_label'] }}</h3>
                        @endif

                        <ul class="kegiatan-daftar">
                            @foreach ($grup['items'] as $kegiatan)
                                @php
                                    $ringkasanJadwal = $kegiatan->rutin
                                        ? JadwalKegiatan::kalimat($kegiatan)
                                        : ($kegiatan->mulai !== null ? JadwalKegiatan::formatTanggalDenganHari($kegiatan->mulai) : '');
                                @endphp
                                <li wire:key="lewat-{{ $kegiatan->id }}">
                                    <h4>
                                        <a href="{{ route('kegiatan.detail', $kegiatan) }}" wire:navigate>{{ $kegiatan->judul }}</a>
                                    </h4>

                                    @if ($ringkasanJadwal !== '')
                                        <p class="meta">{{ $ringkasanJadwal }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>

            <x-paginasi :paginator="$this->sudahLewat" label="Navigasi halaman arsip kegiatan" />
        @endif
    </section>
</div>
