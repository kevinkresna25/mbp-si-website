<?php

use App\Enums\PeriodePapan;
use App\Enums\TingkatSedekah;
use App\Support\Qris\PapanSedekah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Papan Sedekah')] class extends Component
{
    #[Computed]
    public function bulanIni(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    #[Computed]
    public function namaBulan(): string
    {
        return $this->bulanIni->locale('id')->translatedFormat('F Y');
    }

    /**
     * @return Collection<int, array{user_id: int, nama: string, kali: int, tingkat: ?TingkatSedekah}>
     */
    #[Computed]
    public function terajin(): Collection
    {
        return PapanSedekah::terajin(PeriodePapan::Bulan, $this->bulanIni);
    }

    /**
     * @return Collection<int, array{user_id: int, nama: string, total: int, tingkat: ?TingkatSedekah}>
     */
    #[Computed]
    public function terbanyak(): Collection
    {
        return PapanSedekah::terbanyak(PeriodePapan::Bulan, $this->bulanIni);
    }

    /**
     * @return array{jumlah: int, total: int}
     */
    #[Computed]
    public function hambaAllah(): array
    {
        return PapanSedekah::hambaAllah(PeriodePapan::Bulan, $this->bulanIni);
    }
};
?>

<div class="mx-auto max-w-3xl space-y-8">
    <header class="flex flex-wrap items-baseline justify-between gap-4">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold tracking-tight text-neutral-900 sm:text-3xl">
                Papan Sedekah
            </h1>
            <p class="text-neutral-600">
                {{ $this->namaBulan }}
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

    <div x-data="{ tab: 'terajin' }" class="space-y-6">
        <div role="tablist" aria-label="Peringkat Papan Sedekah" class="flex flex-wrap gap-2 border-b border-neutral-200 pb-3">
            <button
                type="button"
                id="tab-terajin"
                x-ref="tabTerajin"
                role="tab"
                aria-controls="panel-terajin"
                aria-selected="true"
                x-bind:aria-selected="tab === 'terajin'"
                x-on:click="tab = 'terajin'"
                x-on:keydown.arrow-right.prevent="tab = 'terbanyak'; $refs.tabTerbanyak.focus()"
                x-on:keydown.arrow-left.prevent="tab = 'terbanyak'; $refs.tabTerbanyak.focus()"
                x-bind:class="tab === 'terajin' ? 'border-aktif bg-aktif text-aktif-teks' : 'border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900'"
                class="inline-flex min-h-11 cursor-pointer items-center rounded-[1.25rem_1.25rem_0.5rem_0.5rem] border px-4 py-2 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                Terajin
            </button>

            <button
                type="button"
                id="tab-terbanyak"
                x-ref="tabTerbanyak"
                role="tab"
                aria-controls="panel-terbanyak"
                aria-selected="false"
                x-bind:aria-selected="tab === 'terbanyak'"
                x-on:click="tab = 'terbanyak'"
                x-on:keydown.arrow-right.prevent="tab = 'terajin'; $refs.tabTerajin.focus()"
                x-on:keydown.arrow-left.prevent="tab = 'terajin'; $refs.tabTerajin.focus()"
                x-bind:class="tab === 'terbanyak' ? 'border-aktif bg-aktif text-aktif-teks' : 'border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900'"
                class="inline-flex min-h-11 cursor-pointer items-center rounded-[1.25rem_1.25rem_0.5rem_0.5rem] border px-4 py-2 font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                Terbanyak
            </button>
        </div>

        <div
            id="panel-terajin"
            role="tabpanel"
            aria-labelledby="tab-terajin"
            x-bind:hidden="tab !== 'terajin'"
            class="space-y-3"
        >
            <p class="text-sm text-neutral-600">
                Diurutkan dari jumlah hari bersedekah bulan ini.
            </p>

            @if ($this->terajin->isEmpty())
                <p class="border-y border-neutral-200 py-6 text-neutral-600">
                    {{ $this->hambaAllah['jumlah'] === 0 ? 'Belum ada sedekah QRIS bulan ini.' : 'Belum ada nama di peringkat bulan ini.' }}
                </p>
            @else
                <ol class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->terajin as $baris)
                        <li wire:key="terajin-{{ $loop->index }}" class="flex flex-wrap items-baseline justify-between gap-3 py-4">
                            <span class="flex items-baseline gap-3">
                                <span class="w-6 font-bold tabular-nums text-neutral-600">{{ $loop->iteration }}.</span>
                                <span class="font-semibold text-neutral-900">{{ $baris['nama'] }}</span>
                            </span>
                            <span class="font-semibold tabular-nums text-neutral-700">
                                {{ $baris['kali'] }} kali
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>

        <div
            id="panel-terbanyak"
            role="tabpanel"
            aria-labelledby="tab-terbanyak"
            hidden
            x-bind:hidden="tab !== 'terbanyak'"
            class="space-y-3"
        >
            <p class="text-sm text-neutral-600">
                Diurutkan dari total sedekah bulan ini. Nominal tidak ditampilkan.
            </p>

            @if ($this->terbanyak->isEmpty())
                <p class="border-y border-neutral-200 py-6 text-neutral-600">
                    {{ $this->hambaAllah['jumlah'] === 0 ? 'Belum ada sedekah QRIS bulan ini.' : 'Belum ada nama di peringkat bulan ini.' }}
                </p>
            @else
                <ol class="divide-y divide-neutral-200 border-y border-neutral-200">
                    @foreach ($this->terbanyak as $baris)
                        <li wire:key="terbanyak-{{ $loop->index }}" class="flex items-baseline gap-3 py-4">
                            <span class="w-6 font-bold tabular-nums text-neutral-600">{{ $loop->iteration }}.</span>
                            <span class="font-semibold text-neutral-900">{{ $baris['nama'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>

    @if ($this->hambaAllah['jumlah'] > 0)
        <p class="border-y border-neutral-200 py-4 font-semibold tabular-nums text-neutral-900">
            Hamba Allah: {{ $this->hambaAllah['jumlah'] }} sedekah bulan ini
        </p>
    @endif

    <p class="text-sm text-neutral-600">
        Hanya Sedekah QRIS di website yang dihitung.
    </p>
</div>
