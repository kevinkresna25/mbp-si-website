<?php

use App\Models\Kabar;
use App\Models\Kegiatan;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Galeri')] class extends Component
{
    use WithPagination {
        setPage as private baseSetPage;
    }

    private const int PER_HALAMAN = 24;

    public function setPage(mixed $page, string $pageName = 'page'): void
    {
        $sebelum = $this->getPage($pageName);
        $this->baseSetPage($page, $pageName);

        if ($this->getPage($pageName) !== $sebelum) {
            $this->js("document.getElementById('galeri-heading')?.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' })");
        }
    }

    /**
     * Menggabungkan Kegiatan dan Kabar tampil yang memiliki tautan album https, terbaru dulu.
     *
     * @return LengthAwarePaginator<int, array{kunci: string, judul: string, url_gambar: ?string, tautan_album: string, bulan: string, bulan_iso: string}>
     */
    #[Computed]
    public function daftarAlbum(): LengthAwarePaginator
    {
        // shortcut: semua album dimuat lalu dipotong di PHP, ganti ke query UNION bila album ribuan.
        $kolom = ['id', 'slug', 'judul', 'gambar', 'tautan_album', 'created_at'];

        $kegiatan = Kegiatan::tampil()
            ->select($kolom)
            ->whereNotNull('tautan_album')
            ->where('tautan_album', '!=', '')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Kegiatan $item): bool => filled($item->tautan_album) && str_starts_with(strtolower($item->tautan_album), 'https://'));

        $kabar = Kabar::tampil()
            ->select($kolom)
            ->whereNotNull('tautan_album')
            ->where('tautan_album', '!=', '')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Kabar $item): bool => filled($item->tautan_album) && str_starts_with(strtolower($item->tautan_album), 'https://'));

        $semua = $kegiatan->toBase()
            ->concat($kabar->toBase())
            ->sort(static function (Kegiatan|Kabar $a, Kegiatan|Kabar $b): int {
                $waktuA = $a->created_at?->getTimestamp() ?? 0;
                $waktuB = $b->created_at?->getTimestamp() ?? 0;

                return $waktuB <=> $waktuA ?: $b->id <=> $a->id;
            })
            ->values();

        $total = $semua->count();
        $halamanTerakhir = max((int) ceil($total / self::PER_HALAMAN), 1);
        $halAsli = (int) $this->getPage();
        $hal = min(max($halAsli, 1), $halamanTerakhir);

        if ($hal !== $halAsli) {
            $this->baseSetPage($hal);
        }

        $items = $semua->forPage($hal, self::PER_HALAMAN)
            ->values()
            ->map(static function (Kegiatan|Kabar $item): array {
                $waktu = $item->created_at?->copy()->setTimezone('Asia/Jakarta');

                return [
                    'kunci' => ($item instanceof Kegiatan ? 'kegiatan-' : 'kabar-').$item->id,
                    'judul' => $item->judul,
                    'url_gambar' => $item->urlGambar(),
                    'tautan_album' => (string) $item->tautan_album,
                    'bulan' => $waktu?->locale('id')->translatedFormat('F Y') ?? '',
                    'bulan_iso' => $waktu?->format('Y-m') ?? '',
                ];
            });

        return new LengthAwarePaginator($items, $total, self::PER_HALAMAN, $hal);
    }
};
?>

<div class="galeri">
    <header class="galeri-judul">
        <h1 id="galeri-heading" tabindex="-1">Galeri</h1>

        <a href="{{ route('kegiatan') }}" wire:navigate class="galeri-tautan">
            Kegiatan
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
        </a>
    </header>

    @if ($this->daftarAlbum->isEmpty())
        <p class="galeri-kosong">
            Belum ada album foto. Foto kegiatan masjid akan tampil di sini.<br>
            <a href="{{ route('kegiatan') }}" wire:navigate>Lihat kegiatan</a>
        </p>
    @else
        <ul class="galeri-kisi">
            @foreach ($this->daftarAlbum as $album)
                <li wire:key="{{ $album['kunci'] }}" class="galeri-album">
                    <a href="{{ $album['tautan_album'] }}" target="_blank" rel="noopener noreferrer">
                        @if ($album['url_gambar'] !== null)
                            <span class="galeri-sampul"><img src="{{ $album['url_gambar'] }}" alt="" loading="lazy"></span>
                        @else
                            <span class="galeri-tanpa"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-9 8"/></svg></span>
                        @endif
                        <span class="galeri-judul-album">{{ $album['judul'] }}</span>
                        <span class="galeri-waktu">
                            <time datetime="{{ $album['bulan_iso'] }}">{{ $album['bulan'] }}</time>
                            <svg class="galeri-keluar" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                        </span>
                        <span class="sr-only"> (buka album di tab baru)</span>
                    </a>
                </li>
            @endforeach
        </ul>

        <x-paginasi :paginator="$this->daftarAlbum" label="Navigasi halaman galeri" />
    @endif
</div>
