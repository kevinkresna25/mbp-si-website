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

<div class="mx-auto max-w-3xl space-y-8">
    <header class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Galeri
        </h1>

        <a
            href="{{ route('kegiatan') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center gap-1.5 font-semibold text-neutral-700 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:text-neutral-900 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            <svg aria-hidden="true" viewBox="0 0 20 20" class="size-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 4 7 10l6 6"/></svg>
            Kegiatan
        </a>
    </header>

    @if ($this->daftarAlbum->isEmpty())
        <p class="border-y border-neutral-200 py-5 text-neutral-600">
            Belum ada foto.
        </p>
    @else
        <ul class="grid grid-cols-1 gap-x-6 gap-y-8 border-y border-neutral-200 py-6 sm:grid-cols-2">
            @foreach ($this->daftarAlbum as $item)
                <li wire:key="{{ $item['kunci'] }}" class="min-w-0">
                    <h2 class="text-lg font-bold text-neutral-900">
                        <a
                            href="{{ $item['tautan_album'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group block rounded-lg focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]"
                        >
                            @if ($item['url_gambar'] !== null)
                                <img
                                    src="{{ $item['url_gambar'] }}"
                                    alt=""
                                    loading="lazy"
                                    class="mb-2.5 aspect-[4/3] w-full rounded-lg border border-neutral-200 bg-neutral-100 object-cover"
                                >
                            @endif

                            <span class="inline-flex min-h-11 items-center gap-1.5">
                                <span class="underline decoration-neutral-300 decoration-2 underline-offset-6 group-hover:decoration-emas">{{ $item['judul'] }}</span>
                                <span class="sr-only"> (buka album di tab baru)</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 3h6v6M10 10 17 3M17 13v4a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/></svg>
                            </span>
                        </a>
                    </h2>
                </li>
            @endforeach
        </ul>
    @endif
</div>
