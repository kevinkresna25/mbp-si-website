<?php

use App\Enums\PeriodeDonatur;
use App\Support\Qris\DaftarDonatur;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Donatur Masjid Bukit Palma')] class extends Component
{
    #[Url]
    public string $tab = 'terbaru';

    #[Url]
    public string $periode = 'bulan';

    public function pilihTab(string $tab): void
    {
        $this->tab = in_array($tab, ['terbaru', 'terbesar', 'rutin'], true) ? $tab : 'terbaru';
    }

    public function pilihPeriode(string $periode): void
    {
        $this->periode = (PeriodeDonatur::tryFrom($periode) ?? PeriodeDonatur::Bulan)->value;
    }

    #[Computed]
    public function tabTerpilih(): string
    {
        return in_array($this->tab, ['terbaru', 'terbesar', 'rutin'], true) ? $this->tab : 'terbaru';
    }

    #[Computed]
    public function periodeTerpilih(): PeriodeDonatur
    {
        return PeriodeDonatur::tryFrom($this->periode) ?? PeriodeDonatur::Bulan;
    }

    #[Computed]
    public function kini(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    #[Computed]
    public function labelRingkasan(): string
    {
        if ($this->periodeTerpilih === PeriodeDonatur::Bulan) {
            return $this->kini->locale('id')->translatedFormat('F Y');
        }

        return $this->periodeTerpilih->label();
    }

    /**
     * @return array{total: int, donatur: int}
     */
    #[Computed]
    public function ringkasan(): array
    {
        return DaftarDonatur::ringkasan($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return Collection<int, array{nama: string, nominal: int, waktu: CarbonImmutable}>
     */
    #[Computed]
    public function terbaru(): Collection
    {
        return DaftarDonatur::terbaru($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return Collection<int, array{urutan: int, nama: string, total: int}>
     */
    #[Computed]
    public function terbesar(): Collection
    {
        return DaftarDonatur::terbesar($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return Collection<int, array{urutan: int, nama: string, kali: int}>
     */
    #[Computed]
    public function palingRutin(): Collection
    {
        return DaftarDonatur::palingRutin($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return array{jumlah: int, total: int}
     */
    #[Computed]
    public function hambaAllah(): array
    {
        return DaftarDonatur::hambaAllah($this->periodeTerpilih, $this->kini);
    }
};
?>

@php
    $tabAktif = $this->tabTerpilih;
    $pilihanPeriode = [
        ['nilai' => PeriodeDonatur::Pekan->value, 'label' => 'Pekan ini'],
        ['nilai' => PeriodeDonatur::Bulan->value, 'label' => 'Bulan ini'],
        ['nilai' => PeriodeDonatur::Semua->value, 'label' => 'Sepanjang masa'],
    ];

    $daftarTab = [
        [
            'id' => 'terbaru',
            'label' => 'Terbaru',
            'ref' => 'tabTerbaru',
            'next' => 'terbesar',
            'nextRef' => 'tabTerbesar',
            'prev' => 'rutin',
            'prevRef' => 'tabRutin',
        ],
        [
            'id' => 'terbesar',
            'label' => 'Terbesar',
            'ref' => 'tabTerbesar',
            'next' => 'rutin',
            'nextRef' => 'tabRutin',
            'prev' => 'terbaru',
            'prevRef' => 'tabTerbaru',
        ],
        [
            'id' => 'rutin',
            'label' => 'Paling Rutin',
            'ref' => 'tabRutin',
            'next' => 'terbaru',
            'nextRef' => 'tabTerbaru',
            'prev' => 'terbesar',
            'prevRef' => 'tabTerbesar',
        ],
    ];

    $daftar = match ($tabAktif) {
        'terbesar' => $this->terbesar,
        'rutin' => $this->palingRutin,
        default => $this->terbaru,
    };
@endphp

<div class="mx-auto max-w-3xl space-y-8">
    <header class="flex flex-wrap items-baseline justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
                Donatur Masjid Bukit Palma
            </h1>
            <p class="tabular-nums text-neutral-600">
                {{ Rupiah::format($this->ringkasan['total']) }} dari {{ $this->ringkasan['donatur'] }} donatur · {{ $this->labelRingkasan }}
            </p>
        </div>

        <a
            href="{{ route('donasi') }}"
            wire:navigate
            class="inline-flex min-h-11 items-center font-semibold text-neutral-900 underline decoration-neutral-300 decoration-2 underline-offset-6 hover:decoration-emas focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
        >
            Sedekah lewat QRIS
        </a>
    </header>

    <div class="space-y-6">
        <div role="tablist" aria-label="Daftar Donatur" class="flex flex-wrap gap-2 border-b border-neutral-200 pb-3">
            @foreach ($daftarTab as $tabItem)
                @php
                    $aktif = $tabAktif === $tabItem['id'];
                @endphp
                <button
                    type="button"
                    wire:key="tab-{{ $tabItem['id'] }}"
                    id="tab-{{ $tabItem['id'] }}"
                    x-ref="{{ $tabItem['ref'] }}"
                    role="tab"
                    aria-controls="panel-{{ $tabItem['id'] }}"
                    aria-selected="{{ $aktif ? 'true' : 'false' }}"
                    wire:click="pilihTab('{{ $tabItem['id'] }}')"
                    x-on:keydown.arrow-right.prevent="$refs.{{ $tabItem['nextRef'] }}.focus(); $wire.pilihTab('{{ $tabItem['next'] }}')"
                    x-on:keydown.arrow-left.prevent="$refs.{{ $tabItem['prevRef'] }}.focus(); $wire.pilihTab('{{ $tabItem['prev'] }}')"
                    @class([
                        'inline-flex min-h-11 cursor-pointer items-center rounded-[1.25rem_1.25rem_0.5rem_0.5rem] border px-4 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                        'border-aktif bg-aktif font-bold text-aktif-teks' => $aktif,
                        'border-neutral-300 bg-white font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900' => ! $aktif,
                    ])
                >
                    {{ $tabItem['label'] }}
                </button>
            @endforeach
        </div>

        <div role="group" aria-label="Periode donatur" class="flex flex-wrap gap-2">
            @foreach ($pilihanPeriode as $opsi)
                @php
                    $periodeAktif = $this->periodeTerpilih->value === $opsi['nilai'];
                @endphp
                <button
                    type="button"
                    wire:key="periode-{{ $opsi['nilai'] }}"
                    wire:click="pilihPeriode('{{ $opsi['nilai'] }}')"
                    aria-pressed="{{ $periodeAktif ? 'true' : 'false' }}"
                    @class([
                        'inline-flex min-h-11 cursor-pointer items-center rounded-[1rem_1rem_0.5rem_0.5rem] border px-3.5 py-2 text-base focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900',
                        'border-aktif bg-aktif font-bold text-aktif-teks' => $periodeAktif,
                        'border-neutral-300 bg-white font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900' => ! $periodeAktif,
                    ])
                >
                    {{ $opsi['label'] }}
                </button>
            @endforeach
        </div>

        <div
            wire:key="panel-{{ $tabAktif }}-{{ $this->periodeTerpilih->value }}"
            id="panel-{{ $tabAktif }}"
            role="tabpanel"
            aria-labelledby="tab-{{ $tabAktif }}"
            class="space-y-4"
        >
            @if ($daftar->isEmpty())
                <p class="border-y border-neutral-200 py-6 text-neutral-600">
                    Belum ada sedekah pada periode ini.
                </p>
            @else
                <ol class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($daftar as $baris)
                        @if ($tabAktif === 'terbaru')
                            <li wire:key="terbaru-{{ $loop->index }}" class="flex flex-wrap items-baseline justify-between gap-3 py-4">
                                <span class="flex min-w-0 items-baseline gap-x-3">
                                    <span class="w-6 shrink-0 font-bold tabular-nums text-neutral-600">{{ $loop->iteration }}.</span>
                                    <span class="min-w-0">
                                        <span class="block font-semibold text-neutral-900 [overflow-wrap:anywhere]">{{ $baris['nama'] }}</span>
                                        <span class="block text-sm tabular-nums text-neutral-600">
                                            {{ $baris['waktu']->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('j M Y, H.i') }}
                                        </span>
                                    </span>
                                </span>
                                <span class="font-semibold tabular-nums text-neutral-900">
                                    {{ Rupiah::format($baris['nominal']) }}
                                </span>
                            </li>
                        @else
                            <li wire:key="{{ $tabAktif }}-{{ $loop->index }}" class="flex flex-wrap items-baseline justify-between gap-3 py-4">
                                <span class="flex min-w-0 items-baseline gap-x-3">
                                    <span class="w-6 shrink-0 font-bold tabular-nums text-neutral-600">{{ $baris['urutan'] }}.</span>
                                    <span class="font-semibold text-neutral-900 [overflow-wrap:anywhere]">{{ $baris['nama'] }}</span>
                                </span>
                                <span class="font-semibold tabular-nums text-neutral-700">
                                    {{ $tabAktif === 'terbesar' ? Rupiah::format($baris['total']) : "{$baris['kali']} kali" }}
                                </span>
                            </li>
                        @endif
                    @endforeach
                </ol>
            @endif
        </div>

        @if ($tabAktif !== 'terbaru' && $this->hambaAllah['jumlah'] > 0)
            <p class="border-y border-neutral-200 py-4 font-semibold tabular-nums text-neutral-900">
                Hamba Allah: {{ $this->hambaAllah['jumlah'] }} sedekah, {{ Rupiah::format($this->hambaAllah['total']) }}
            </p>
        @endif
    </div>

    <p class="text-sm text-neutral-600">
        Hanya sedekah lewat website yang dihitung.
    </p>
</div>
