<?php

use App\Filament\Pages\Dasbor\Sedekah;
use App\Filament\Pages\Dasbor\TransferManual;
use App\Models\Kampanye;
use App\Support\Rupiah;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Infaq dan Donasi')] class extends Component
{
    /**
     * @return Collection<int, array{model: Kampanye, terkumpul: int, tercapai: bool, persen: int}>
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
                ];
            });
    }
};
?>

@php
    $lengkung = '<svg aria-hidden="true" viewBox="0 0 16 12" class="mr-2 inline size-[0.8em] align-[-0.05em]" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12V8a6 6 0 0 1 12 0v4"/></svg>';
    $tautanInline = 'rounded-sm font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-4 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900';
@endphp

<div class="mx-auto max-w-3xl space-y-10">
    <header class="space-y-2">
        <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
            Infaq dan Donasi
        </h1>
    </header>

    <section aria-labelledby="sedekah-qris-heading" class="space-y-4">
        <h2 id="sedekah-qris-heading" class="text-xl font-bold text-neutral-900">
            {!! $lengkung !!}Sedekah lewat QRIS
        </h2>
        <p class="text-neutral-700">
            Sedekah Anda tercatat atas nama Anda dan tampil di daftar Donatur.
        </p>
        <div>
            <a
                href="{{ Sedekah::getUrl() }}"
                class="flex min-h-12 w-full items-center justify-center rounded-[1.75rem_1.75rem_0.75rem_0.75rem] bg-grafit px-6 text-center text-lg font-bold text-[#f6f3ee] ring-1 ring-grafit-garis hover:bg-[#33363c] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-neutral-900 sm:w-fit"
            >
                Sedekah Sekarang
            </a>
        </div>
    </section>

    @if ($this->daftarKampanye->isNotEmpty())
        <section aria-labelledby="kampanye-heading" class="space-y-5">
            <h2 id="kampanye-heading" class="text-xl font-bold text-neutral-900">
                {!! $lengkung !!}Kampanye
            </h2>

            <div class="divide-y divide-neutral-200 border-y border-neutral-200">
                @foreach ($this->daftarKampanye as $item)
                    @php
                        $kampanye = $item['model'];
                    @endphp
                    <article wire:key="kampanye-{{ $kampanye->id }}" aria-labelledby="kampanye-{{ $kampanye->id }}-judul" class="space-y-4 py-6">
                        @if (filled($kampanye->gambar))
                            <img
                                src="{{ route('donasi.kampanye.gambar', $kampanye) }}"
                                alt="{{ $kampanye->judul }}"
                                loading="lazy"
                                class="w-full rounded-lg border border-neutral-200 object-cover"
                            >
                        @endif

                        <div class="space-y-2">
                            <h3 id="kampanye-{{ $kampanye->id }}-judul" class="text-xl font-bold text-neutral-900">
                                {{ $kampanye->judul }}
                            </h3>

                            @if (filled($kampanye->keterangan))
                                <p class="whitespace-pre-line text-neutral-700">
                                    {{ $kampanye->keterangan }}
                                </p>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <div
                                role="progressbar"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $item['persen'] }}"
                                aria-valuetext="{{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}"
                                aria-labelledby="kampanye-{{ $kampanye->id }}-judul"
                                class="h-2 w-full overflow-hidden rounded-full bg-neutral-200"
                            >
                                <div class="h-full rounded-full bg-emas" style="width: {{ $item['persen'] }}%"></div>
                            </div>

                            <p class="font-semibold tabular-nums text-neutral-900">
                                {{ Rupiah::format($item['terkumpul']) }} terkumpul dari target {{ Rupiah::format($kampanye->target) }}
                            </p>

                            @if ($item['tercapai'])
                                <p class="font-semibold text-neutral-900">
                                    Target tercapai, alhamdulillah.
                                </p>
                            @endif

                            <p class="text-sm text-neutral-600">
                                Angka diperbarui setiap ada donasi tercatat, sebelum Tutup Buku.
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    <p class="border-t border-neutral-200 pt-6 text-neutral-700">
        Ingin transfer manual? Nomor rekening masjid tersedia di Dasbor sesudah Anda masuk.
        <a
            href="{{ TransferManual::getUrl() }}"
            class="{{ $tautanInline }}"
        >Transfer Manual</a>
    </p>
</div>
