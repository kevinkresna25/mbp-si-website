<?php

use App\Models\Kabar;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Kabar')] class extends Component
{
    use WithPagination {
        setPage as private baseSetPage;
    }

    public function setPage(mixed $page, string $pageName = 'page'): void
    {
        $sebelum = $this->getPage($pageName);
        $this->baseSetPage($page, $pageName);

        if ($this->getPage($pageName) !== $sebelum) {
            $this->js("document.getElementById('kabar-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
        }
    }

    /**
     * @return LengthAwarePaginator<int, Kabar>
     */
    #[Computed]
    public function daftarKabar(): LengthAwarePaginator
    {
        $query = Kabar::tampil()->urutanSematan();

        $hasil = $query->paginate(10);
        if ($hasil->currentPage() > $hasil->lastPage()) {
            $this->baseSetPage($hasil->lastPage());
            $hasil = $query->paginate(10, page: $hasil->lastPage());
        }

        return $hasil;
    }

    /**
     * @return array{sorotan: ?Kabar, kelompok: list<array{tahun: ?int, kabar: list<Kabar>}>}
     */
    #[Computed]
    public function susunan(): array
    {
        $paginator = $this->daftarKabar;
        /** @var list<Kabar> $daftar */
        $daftar = array_values($paginator->items());

        $sorotan = null;
        if ($paginator->currentPage() === 1 && $daftar !== [] && filled($daftar[0]->gambar)) {
            $sorotan = array_shift($daftar);
        }

        $tahunAktif = now('Asia/Jakarta')->year;
        $kelompok = [];

        foreach ($daftar as $kabar) {
            $tahunKabar = $kabar->created_at?->copy()->setTimezone('Asia/Jakarta')->year;

            if ($tahunKabar !== null && $tahunKabar !== $tahunAktif) {
                $tahunAktif = $tahunKabar;
                $kelompok[] = [
                    'tahun' => $tahunKabar,
                    'kabar' => [$kabar],
                ];

                continue;
            }

            if ($kelompok === []) {
                $kelompok[] = [
                    'tahun' => null,
                    'kabar' => [$kabar],
                ];

                continue;
            }

            $kelompok[array_key_last($kelompok)]['kabar'][] = $kabar;
        }

        return [
            'sorotan' => $sorotan,
            'kelompok' => $kelompok,
        ];
    }
};
?>

<div class="kabar-halaman">
    <header class="kabar-judul">
        <h1 id="kabar-heading" tabindex="-1">Kabar</h1>

        <a href="{{ route('galeri') }}" wire:navigate class="kabar-tautan">
            Galeri
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
        </a>
    </header>

    @if ($this->daftarKabar->isEmpty())
        <p class="kabar-kosong">
            Belum ada kabar. Pengumuman dan berita masjid akan tampil di sini.<br>
            <a href="{{ route('kegiatan') }}" wire:navigate>Lihat kegiatan</a>
        </p>
    @else
        @php
            $susunan = $this->susunan;
            $hitunganTahun = [];
        @endphp

        @if ($susunan['sorotan'] !== null)
            <x-kabar-sorotan :kabar="$susunan['sorotan']" tingkat="h2" />
        @endif

        @if ($susunan['kelompok'] !== [])
            <div class="kabar-kolom">
                @foreach ($susunan['kelompok'] as $grup)
                    @php
                        $idTahun = null;
                        if ($grup['tahun'] !== null) {
                            $hitunganTahun[$grup['tahun']] = ($hitunganTahun[$grup['tahun']] ?? 0) + 1;
                            $idTahun = 'kabar-tahun-'.$grup['tahun'].($hitunganTahun[$grup['tahun']] > 1 ? '-'.$hitunganTahun[$grup['tahun']] : '');
                        }
                    @endphp

                    @if ($idTahun !== null)
                        <p wire:key="label-{{ $idTahun }}" class="kabar-tahun" id="{{ $idTahun }}">{{ $grup['tahun'] }}</p>
                    @endif

                    <ul
                        wire:key="daftar-{{ $idTahun ?? 'kini' }}"
                        class="kabar-daftar"
                        @if ($idTahun !== null) aria-labelledby="{{ $idTahun }}" @endif
                    >
                        @foreach ($grup['kabar'] as $kabar)
                            <li wire:key="kabar-{{ $kabar->id }}">
                                <x-kabar-baris :kabar="$kabar" tingkat="h2" />
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        @endif

        <x-paginasi :paginator="$this->daftarKabar" label="Navigasi halaman kabar" />
    @endif
</div>
