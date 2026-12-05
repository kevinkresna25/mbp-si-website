<?php

use App\Models\Kabar;
use App\Support\HtmlBersih;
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

    public function formatTanggal(Kabar $kabar): string
    {
        $waktu = $kabar->created_at?->setTimezone('Asia/Jakarta');

        if ($waktu === null) {
            return '';
        }

        return $waktu->locale('id')->translatedFormat('j F Y');
    }

    public function cuplikan(?string $html): string
    {
        $bersih = HtmlBersih::dari($html);
        if ($bersih === '') {
            return '';
        }

        $denganSpasi = preg_replace('#</(?:p|h2|h3|li|blockquote)>|<br\b[^>]*>#i', ' ', $bersih) ?? $bersih;
        $teks = html_entity_decode(strip_tags($denganSpasi), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $ringkas = trim(preg_replace('/[\p{Z}\s]+/u', ' ', $teks) ?? '');

        if (mb_strlen($ringkas) <= 160) {
            return $ringkas;
        }

        return rtrim(mb_substr($ringkas, 0, 159)).'…';
    }
};
?>

<div class="mx-auto max-w-3xl space-y-8">
    <header>
        <h1 id="kabar-heading" class="scroll-mt-6 text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Kabar
        </h1>
    </header>

    @if ($this->daftarKabar->isEmpty())
        <p class="border-y border-neutral-200 py-5 text-neutral-600">
            Belum ada kabar.
        </p>
    @else
        <div class="divide-y divide-neutral-200 border-y border-neutral-200">
            @foreach ($this->daftarKabar as $kabar)
                @php
                    $cuplikan = $this->cuplikan($kabar->isi);
                @endphp
                <article wire:key="kabar-{{ $kabar->id }}" class="space-y-2 py-5">
                    <h2 class="text-xl font-bold text-neutral-900">
                        <a
                            href="{{ route('kabar.detail', $kabar) }}"
                            wire:navigate
                            class="underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 [overflow-wrap:anywhere]"
                        >
                            {{ $kabar->judul }}
                        </a>
                    </h2>

                    @if ($kabar->created_at !== null)
                        <p class="text-sm text-neutral-600">
                            <time datetime="{{ $kabar->created_at->setTimezone('Asia/Jakarta')->toIso8601String() }}">
                                {{ $this->formatTanggal($kabar) }}
                            </time>
                        </p>
                    @endif

                    @if ($cuplikan !== '')
                        <p class="text-neutral-700 [overflow-wrap:anywhere]">
                            {{ $cuplikan }}
                        </p>
                    @endif
                </article>
            @endforeach
        </div>

        <x-paginasi :paginator="$this->daftarKabar" label="Navigasi halaman kabar" />
    @endif
</div>
