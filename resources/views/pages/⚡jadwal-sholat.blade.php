<?php

use App\Support\JadwalSholat;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Jadwal Sholat')] class extends Component
{
    /**
     * @var list<string>
     */
    public const array WAKTU = ['imsak', 'subuh', 'terbit', 'dzuhur', 'ashar', 'maghrib', 'isya'];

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

    /**
     * @return array<string, array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string}>
     */
    #[Computed]
    public function jadwalBulanIni(): array
    {
        return JadwalSholat::bulan($this->hariIni->year, $this->hariIni->month);
    }
};
?>

<div class="space-y-8">
    <header class="space-y-2">
        <h1 class="text-2xl font-semibold tracking-tight text-neutral-900 sm:text-3xl">
            Jadwal Sholat
        </h1>
        <p class="text-sm text-neutral-600">
            {{ $this->hariIni->locale('id')->translatedFormat('l, j F Y') }} · Waktu Indonesia Barat (WIB)
        </p>
    </header>

    <section aria-labelledby="jadwal-hari-ini-heading" class="rounded-lg border border-neutral-200 p-6">
        <h2 id="jadwal-hari-ini-heading" class="text-lg font-semibold text-neutral-900">
            Jadwal Hari Ini
        </h2>

        <dl class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
            @foreach (self::WAKTU as $waktu)
                <div class="rounded-md border border-neutral-100 bg-neutral-50 px-3 py-2.5">
                    <dt class="text-xs font-medium text-neutral-600">{{ ucfirst($waktu) }}</dt>
                    <dd class="mt-1 text-lg font-semibold tabular-nums text-neutral-900">
                        {{ $this->jadwalHariIni[$waktu] }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section aria-labelledby="jadwal-bulanan-heading" class="space-y-4">
        <h2 id="jadwal-bulanan-heading" class="text-lg font-semibold text-neutral-900">
            Jadwal Bulan {{ $this->hariIni->locale('id')->translatedFormat('F Y') }}
        </h2>

        <div class="overflow-x-auto rounded-lg border border-neutral-200">
            <table class="min-w-full divide-y divide-neutral-200 text-sm">
                <caption class="caption-top border-b border-neutral-200 bg-neutral-50 px-4 py-2.5 text-left text-xs text-neutral-600">
                    Jadwal sholat bulan {{ $this->hariIni->locale('id')->translatedFormat('F Y') }} untuk {{ config('masjid.nama') }} (WIB).
                </caption>
                <thead class="bg-neutral-50">
                    <tr>
                        <th scope="col" class="px-3 py-2.5 text-left font-medium text-neutral-700">Tanggal</th>
                        @foreach (self::WAKTU as $waktu)
                            <th scope="col" class="px-3 py-2.5 text-left font-medium text-neutral-700">
                                {{ ucfirst($waktu) }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 bg-white">
                    @foreach ($this->jadwalBulanIni as $tanggalKey => $jadwalHarian)
                        @php
                            $isHariIni = $tanggalKey === $this->hariIni->format('Y-m-d');
                            $tanggalBaris = \Carbon\CarbonImmutable::parse($tanggalKey, 'Asia/Jakarta')->locale('id');
                        @endphp
                        <tr
                            @if ($isHariIni) aria-current="date" @endif
                            @class([
                                'bg-neutral-100 font-semibold text-neutral-900' => $isHariIni,
                                'text-neutral-700' => ! $isHariIni,
                            ])
                        >
                            <th scope="row" class="whitespace-nowrap px-3 py-2 text-left font-medium">
                                {{ $tanggalBaris->translatedFormat('D, j M') }}
                            </th>
                            @foreach (self::WAKTU as $waktu)
                                <td class="whitespace-nowrap px-3 py-2 tabular-nums">
                                    {{ $jadwalHarian[$waktu] }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
