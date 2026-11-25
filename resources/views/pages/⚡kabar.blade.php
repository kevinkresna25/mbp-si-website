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
    use WithPagination;

    /**
     * @var array<int, string>
     */
    private const array NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * @return LengthAwarePaginator<int, Kabar>
     */
    #[Computed]
    public function daftarKabar(): LengthAwarePaginator
    {
        return Kabar::tampil()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);
    }

    public function formatTanggal(Kabar $kabar): string
    {
        $waktu = $kabar->created_at?->setTimezone('Asia/Jakarta');

        if ($waktu === null) {
            return '';
        }

        return "{$waktu->day} ".self::NAMA_BULAN[$waktu->month]." {$waktu->year}";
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
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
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

        @if ($this->daftarKabar->hasPages())
            <nav aria-label="Navigasi halaman kabar" class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <p class="text-sm text-neutral-600 tabular-nums">
                    Halaman {{ $this->daftarKabar->currentPage() }} dari {{ $this->daftarKabar->lastPage() }}
                </p>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($this->daftarKabar->onFirstPage())
                        <span class="inline-flex min-h-11 items-center rounded-lg border border-neutral-200 px-3.5 py-2 text-sm font-medium text-neutral-400">
                            Sebelumnya
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="previousPage"
                            wire:loading.attr="disabled"
                            class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60"
                        >
                            Sebelumnya
                        </button>
                    @endif

                    @if ($this->daftarKabar->hasMorePages())
                        <button
                            type="button"
                            wire:click="nextPage"
                            wire:loading.attr="disabled"
                            class="inline-flex min-h-11 cursor-pointer items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 disabled:opacity-60"
                        >
                            Berikutnya
                        </button>
                    @else
                        <span class="inline-flex min-h-11 items-center rounded-lg border border-neutral-200 px-3.5 py-2 text-sm font-medium text-neutral-400">
                            Berikutnya
                        </span>
                    @endif
                </div>
            </nav>
        @endif
    @endif
</div>
