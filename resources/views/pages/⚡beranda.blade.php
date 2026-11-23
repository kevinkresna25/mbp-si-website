<?php

use App\Support\JadwalSholat;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    #[Computed]
    public function hariIni(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    /**
     * @return array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}
     */
    #[Computed]
    public function jadwalHariIni(): array
    {
        return JadwalSholat::hari($this->hariIni);
    }
};
?>

<div class="space-y-8">
    <section class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            {{ config('masjid.nama') }}
        </h1>
        <p class="text-neutral-600">
            {{ config('masjid.alamat') }}
        </p>
    </section>

    <section aria-labelledby="jadwal-hari-ini-heading" class="rounded-lg border border-neutral-200 p-6">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-baseline sm:justify-between">
            <div>
                <h2 id="jadwal-hari-ini-heading" class="text-lg font-semibold text-neutral-900">
                    Jadwal Sholat Hari Ini
                </h2>
                <p class="mt-1 text-sm text-neutral-600">
                    {{ $this->hariIni->locale('id')->translatedFormat('l, j F Y') }} (WIB)
                </p>
            </div>

            <a
                href="{{ route('jadwal-sholat') }}"
                wire:navigate
                class="rounded-sm text-sm font-medium text-neutral-900 underline underline-offset-4 hover:text-neutral-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
            >
                Lihat jadwal bulan ini
            </a>
        </div>

        <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($this->jadwalHariIni as $waktu => $jam)
                <div class="rounded-md border border-neutral-100 bg-neutral-50 px-3 py-2.5">
                    <dt class="text-xs font-medium text-neutral-600">{{ ucfirst($waktu) }}</dt>
                    <dd class="mt-1 text-base font-semibold tabular-nums text-neutral-900">{{ $jam }}</dd>
                </div>
            @endforeach
        </dl>
    </section>
</div>
