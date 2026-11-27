<?php

use App\Enums\PeriodePapan;
use App\Enums\TingkatSedekah;
use App\Support\Qris\PapanSedekah;
use App\Support\Rupiah;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Papan Sedekah')] class extends Component
{
    #[Url]
    public string $periode = 'bulan';

    public function pilihPeriode(string $periode): void
    {
        $this->periode = (PeriodePapan::tryFrom($periode) ?? PeriodePapan::Bulan)->value;
    }

    #[Computed]
    public function periodeTerpilih(): PeriodePapan
    {
        return PeriodePapan::tryFrom($this->periode) ?? PeriodePapan::Bulan;
    }

    #[Computed]
    public function kini(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable();
    }

    #[Computed]
    public function namaBulan(): string
    {
        return $this->kini->locale('id')->translatedFormat('F Y');
    }

    /**
     * @return Collection<int, array{user_id: int, nama: string, kali: int, tingkat: ?TingkatSedekah}>
     */
    #[Computed]
    public function terajin(): Collection
    {
        return PapanSedekah::terajin($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return Collection<int, array{user_id: int, nama: string, total: int, tingkat: ?TingkatSedekah}>
     */
    #[Computed]
    public function terbanyak(): Collection
    {
        return PapanSedekah::terbanyak($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return Collection<int, array{user_id: int, nama: string, pekan: int, tingkat: ?TingkatSedekah}>
     */
    #[Computed]
    public function istiqomah(): Collection
    {
        return PapanSedekah::istiqomah($this->kini);
    }

    /**
     * @return array{jumlah: int, total: int}
     */
    #[Computed]
    public function hambaAllah(): array
    {
        return PapanSedekah::hambaAllah($this->periodeTerpilih, $this->kini);
    }

    /**
     * @return array{
     *     terajin: ?array{peringkat: int, nilai: int},
     *     terbanyak: ?array{peringkat: int, nilai: int},
     *     istiqomah: ?array{peringkat: int, nilai: int},
     * }|null
     */
    #[Computed]
    public function posisiPengguna(): ?array
    {
        $user = Auth::user();

        if ($user === null) {
            return null;
        }

        return [
            'terajin' => PapanSedekah::posisi('terajin', $this->periodeTerpilih, $this->kini, $user),
            'terbanyak' => PapanSedekah::posisi('terbanyak', $this->periodeTerpilih, $this->kini, $user),
            'istiqomah' => PapanSedekah::posisi('istiqomah', $this->periodeTerpilih, $this->kini, $user),
        ];
    }

    /**
     * @return array{
     *     hari: int,
     *     garis: list<array{
     *         peringkat: int,
     *         nama: string,
     *         points: string,
     *         warna: string,
     *         dasharray: ?string,
     *         labelY: float,
     *     }>,
     * }|null
     */
    #[Computed]
    public function grafikTerajin(): ?array
    {
        return $this->siapkanGrafik('terajin');
    }

    /**
     * @return array{
     *     hari: int,
     *     garis: list<array{
     *         peringkat: int,
     *         nama: string,
     *         points: string,
     *         warna: string,
     *         dasharray: ?string,
     *         labelY: float,
     *     }>,
     * }|null
     */
    #[Computed]
    public function grafikTerbanyak(): ?array
    {
        return $this->siapkanGrafik('terbanyak');
    }

    /**
     * Menyusun titik polyline dan posisi label peringkat SVG grafik perlombaan bulanan.
     *
     * @return array{
     *     hari: int,
     *     garis: list<array{
     *         peringkat: int,
     *         nama: string,
     *         points: string,
     *         warna: string,
     *         dasharray: ?string,
     *         labelY: float,
     *     }>,
     * }|null
     */
    private function siapkanGrafik(string $jenis): ?array
    {
        if ($this->periodeTerpilih !== PeriodePapan::Bulan) {
            return null;
        }

        $data = PapanSedekah::grafik($jenis, $this->kini);
        if ($data['garis'] === []) {
            return null;
        }

        $hari = max(1, $data['hari']);
        $maksimum = 1;
        foreach ($data['garis'] as $garis) {
            $maksimum = max([$maksimum, ...$garis['nilai']]);
        }

        $kiri = 24.0;
        $kanan = 556.0;
        $atas = 20.0;
        $bawah = 206.0;

        $warna = [
            'text-neutral-900',
            'text-neutral-700',
            'text-neutral-600',
            'text-neutral-500',
            'text-neutral-400',
        ];
        $pola = [
            null,
            '8 4',
            '4 4',
            '2 3',
            '8 3 2 3',
        ];

        $siap = [];
        foreach ($data['garis'] as $indeks => $garis) {
            $titik = [];
            $yTerakhir = $bawah;

            if ($hari === 1) {
                $nilai = $garis['nilai'][0] ?? 0;
                $y = $bawah - (($nilai / $maksimum) * ($bawah - $atas));
                $yTerakhir = $y;
                $yFormat = number_format($y, 1, '.', '');
                $titik[] = number_format($kiri, 1, '.', '').','.$yFormat;
                $titik[] = number_format($kanan, 1, '.', '').','.$yFormat;
            } else {
                foreach ($garis['nilai'] as $i => $nilai) {
                    $x = $kiri + (($i / ($hari - 1)) * ($kanan - $kiri));
                    $y = $bawah - (($nilai / $maksimum) * ($bawah - $atas));
                    $yTerakhir = $y;
                    $titik[] = number_format($x, 1, '.', '').','.number_format($y, 1, '.', '');
                }
            }

            $siap[] = [
                'peringkat' => $indeks + 1,
                'nama' => $garis['nama'],
                'points' => implode(' ', $titik),
                'warna' => $warna[$indeks] ?? 'text-neutral-400',
                'dasharray' => $pola[$indeks] ?? '8 3 2 3',
                'labelY' => $yTerakhir,
            ];
        }

        // Beri jarak vertikal minimal antar label peringkat di ujung kanan agar tidak bertumpuk saat nilai sama.
        $urutan = array_keys($siap);
        usort($urutan, static fn (int $a, int $b): int => [$siap[$a]['labelY'], $a] <=> [$siap[$b]['labelY'], $b]);

        $jarakMinimal = 15.0;
        for ($k = 1; $k < count($urutan); $k++) {
            $sebelumnya = $urutan[$k - 1];
            $sekarang = $urutan[$k];
            if ($siap[$sekarang]['labelY'] < $siap[$sebelumnya]['labelY'] + $jarakMinimal) {
                $siap[$sekarang]['labelY'] = $siap[$sebelumnya]['labelY'] + $jarakMinimal;
            }
        }

        $terakhir = $urutan[count($urutan) - 1];
        if ($siap[$terakhir]['labelY'] > $bawah) {
            $siap[$terakhir]['labelY'] = $bawah;
            for ($k = count($urutan) - 2; $k >= 0; $k--) {
                $sesudahnya = $urutan[$k + 1];
                $sekarang = $urutan[$k];
                $maksY = $siap[$sesudahnya]['labelY'] - $jarakMinimal;
                if ($siap[$sekarang]['labelY'] > $maksY) {
                    $siap[$sekarang]['labelY'] = max($atas, $maksY);
                }
            }
        }

        return [
            'hari' => $hari,
            'garis' => $siap,
        ];
    }
};
?>

@php
    $labelPeriode = $this->periodeTerpilih->label();
    $kosongPeriode = $this->hambaAllah['jumlah'] === 0
        ? "Belum ada sedekah QRIS {$labelPeriode}."
        : "Belum ada nama di peringkat {$labelPeriode}.";
    $posisi = $this->posisiPengguna;

    $pilihanPeriode = [
        ['nilai' => PeriodePapan::Pekan->value, 'label' => 'Pekan ini'],
        ['nilai' => PeriodePapan::Bulan->value, 'label' => 'Bulan ini'],
        ['nilai' => PeriodePapan::Semua->value, 'label' => 'Sepanjang masa'],
    ];

    $daftarTab = [
        [
            'id' => 'terajin',
            'label' => 'Terajin',
            'ref' => 'tabTerajin',
            'next' => 'terbanyak',
            'nextRef' => 'tabTerbanyak',
            'prev' => 'istiqomah',
            'prevRef' => 'tabIstiqomah',
            'penjelasan' => "Diurutkan dari jumlah sedekah {$labelPeriode}.",
            'kosong' => $kosongPeriode,
            'daftar' => $this->terajin,
            'formatNilai' => static fn (array $baris): string => "{$baris['kali']} kali",
            'posisi' => $posisi !== null && $posisi['terajin'] !== null
                ? "Posisi Anda: #{$posisi['terajin']['peringkat']} · {$posisi['terajin']['nilai']} kali"
                : null,
            'belumMasuk' => "Anda belum masuk peringkat {$labelPeriode}.",
            'grafik' => $this->grafikTerajin,
        ],
        [
            'id' => 'terbanyak',
            'label' => 'Terbanyak',
            'ref' => 'tabTerbanyak',
            'next' => 'istiqomah',
            'nextRef' => 'tabIstiqomah',
            'prev' => 'terajin',
            'prevRef' => 'tabTerajin',
            'penjelasan' => "Diurutkan dari total sedekah {$labelPeriode}.",
            'kosong' => $kosongPeriode,
            'daftar' => $this->terbanyak,
            'formatNilai' => static fn (array $baris): string => Rupiah::format($baris['total']),
            'posisi' => $posisi !== null && $posisi['terbanyak'] !== null
                ? "Posisi Anda: #{$posisi['terbanyak']['peringkat']} · ".Rupiah::format($posisi['terbanyak']['nilai'])
                : null,
            'belumMasuk' => "Anda belum masuk peringkat {$labelPeriode}.",
            'grafik' => $this->grafikTerbanyak,
        ],
        [
            'id' => 'istiqomah',
            'label' => 'Istiqomah',
            'ref' => 'tabIstiqomah',
            'next' => 'terajin',
            'nextRef' => 'tabTerajin',
            'prev' => 'terbanyak',
            'prevRef' => 'tabTerbanyak',
            'penjelasan' => 'Pekan berturut-turut bersedekah, minimal sekali tiap pekan (Senin–Ahad).',
            'kosong' => 'Belum ada rangkaian pekan bersedekah.',
            'daftar' => $this->istiqomah,
            'formatNilai' => static fn (array $baris): string => "{$baris['pekan']} pekan",
            'posisi' => $posisi !== null && $posisi['istiqomah'] !== null
                ? "Posisi Anda: #{$posisi['istiqomah']['peringkat']} · {$posisi['istiqomah']['nilai']} pekan"
                : null,
            'belumMasuk' => 'Anda belum punya rangkaian pekan bersedekah.',
            'grafik' => null,
        ],
    ];
@endphp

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
            @foreach ($daftarTab as $tabItem)
                <button
                    type="button"
                    wire:key="tab-{{ $tabItem['id'] }}"
                    id="tab-{{ $tabItem['id'] }}"
                    x-ref="{{ $tabItem['ref'] }}"
                    role="tab"
                    aria-controls="panel-{{ $tabItem['id'] }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    x-bind:aria-selected="tab === '{{ $tabItem['id'] }}'"
                    x-on:click="tab = '{{ $tabItem['id'] }}'"
                    x-on:keydown.arrow-right.prevent="tab = '{{ $tabItem['next'] }}'; $refs.{{ $tabItem['nextRef'] }}.focus()"
                    x-on:keydown.arrow-left.prevent="tab = '{{ $tabItem['prev'] }}'; $refs.{{ $tabItem['prevRef'] }}.focus()"
                    x-bind:class="tab === '{{ $tabItem['id'] }}' ? 'border-aktif bg-aktif font-bold text-aktif-teks' : 'border-neutral-300 bg-white font-medium text-neutral-700 hover:bg-neutral-100 hover:text-neutral-900'"
                    class="inline-flex min-h-11 cursor-pointer items-center rounded-[1.25rem_1.25rem_0.5rem_0.5rem] border px-4 py-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-neutral-900"
                >
                    {{ $tabItem['label'] }}
                </button>
            @endforeach
        </div>

        <div x-bind:hidden="tab === 'istiqomah'">
            <div role="group" aria-label="Periode peringkat" class="flex flex-wrap gap-2">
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
        </div>

        @foreach ($daftarTab as $tabItem)
            @php
                $podium = $tabItem['daftar']->take(3);
                $sisanya = $tabItem['daftar']->slice(3)->values();
            @endphp
            <div
                wire:key="panel-{{ $tabItem['id'] }}"
                id="panel-{{ $tabItem['id'] }}"
                role="tabpanel"
                aria-labelledby="tab-{{ $tabItem['id'] }}"
                @if (! $loop->first) hidden @endif
                x-bind:hidden="tab !== '{{ $tabItem['id'] }}'"
                class="space-y-4"
            >
                <p class="text-sm text-neutral-600">
                    {{ $tabItem['penjelasan'] }}
                </p>

                @if ($tabItem['daftar']->isEmpty())
                    <p class="border-y border-neutral-200 py-6 text-neutral-600">
                        {{ $tabItem['kosong'] }}
                    </p>
                @else
                    <ol class="grid gap-3 sm:grid-cols-3">
                        @foreach ($podium as $baris)
                            <li
                                wire:key="{{ $tabItem['id'] }}-podium-{{ $loop->index }}"
                                @class([
                                    'flex flex-col justify-between gap-3 rounded-[1.5rem_1.5rem_0.75rem_0.75rem] border bg-white p-4',
                                    'border-2 border-neutral-900' => $loop->first,
                                    'border-neutral-300' => ! $loop->first,
                                ])
                            >
                                <div class="space-y-2">
                                    <p class="text-2xl leading-none font-bold tabular-nums text-neutral-900">
                                        <span class="sr-only">Peringkat </span>{{ $loop->iteration }}
                                    </p>
                                    <p class="font-semibold text-neutral-900 [overflow-wrap:anywhere]">
                                        {{ $baris['nama'] }}
                                    </p>
                                    @if ($baris['tingkat'] !== null)
                                        <p>
                                            <span class="inline-flex items-center rounded-md border border-neutral-300 px-2 py-0.5 text-sm font-medium text-neutral-700">
                                                {{ $baris['tingkat']->label() }}
                                            </span>
                                        </p>
                                    @endif
                                </div>

                                <p class="font-bold tabular-nums text-neutral-900">
                                    {{ $tabItem['formatNilai']($baris) }}
                                </p>
                            </li>
                        @endforeach
                    </ol>

                    @if ($sisanya->isNotEmpty())
                        <ol start="4" class="divide-y divide-neutral-200 border-y border-neutral-200">
                            @foreach ($sisanya as $baris)
                                <li wire:key="{{ $tabItem['id'] }}-daftar-{{ $loop->index }}" class="flex flex-wrap items-baseline justify-between gap-3 py-4">
                                    <span class="flex min-w-0 flex-wrap items-baseline gap-x-3 gap-y-1">
                                        <span class="w-6 shrink-0 font-bold tabular-nums text-neutral-600">{{ $loop->index + 4 }}.</span>
                                        <span class="font-semibold text-neutral-900 [overflow-wrap:anywhere]">{{ $baris['nama'] }}</span>
                                        @if ($baris['tingkat'] !== null)
                                            <span class="inline-flex items-center rounded-md border border-neutral-300 px-2 py-0.5 text-sm font-medium text-neutral-700">
                                                {{ $baris['tingkat']->label() }}
                                            </span>
                                        @endif
                                    </span>
                                    <span class="font-semibold tabular-nums text-neutral-700">
                                        {{ $tabItem['formatNilai']($baris) }}
                                    </span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                @endif

                @if ($posisi !== null)
                    <p @class([
                        'border-y border-neutral-200 px-4 py-3',
                        'bg-white font-semibold tabular-nums text-neutral-900' => $tabItem['posisi'] !== null,
                        'text-neutral-600' => $tabItem['posisi'] === null,
                    ])>
                        {{ $tabItem['posisi'] ?? $tabItem['belumMasuk'] }}
                    </p>
                @endif

                @if ($tabItem['grafik'] !== null)
                    @php
                        $grafik = $tabItem['grafik'];
                        $hari = $grafik['hari'];
                    @endphp
                    <figure class="space-y-3 rounded-[1.25rem_1.25rem_0.75rem_0.75rem] border border-neutral-200 bg-white p-4">
                        <figcaption class="font-bold text-neutral-900">
                            Perlombaan 5 besar bulan ini
                        </figcaption>

                        <svg
                            viewBox="0 0 600 240"
                            role="img"
                            aria-label="Grafik akumulasi 5 besar dari tanggal 1 sampai {{ $hari }}."
                            class="h-auto w-full"
                        >
                            <line x1="24" y1="20" x2="556" y2="20" stroke="currentColor" stroke-width="1" class="text-neutral-200" />
                            <line x1="24" y1="113" x2="556" y2="113" stroke="currentColor" stroke-width="1" class="text-neutral-200" />
                            <line x1="24" y1="206" x2="556" y2="206" stroke="currentColor" stroke-width="1" class="text-neutral-300" />

                            <text x="24" y="226" fill="currentColor" class="text-xs tabular-nums text-neutral-600">1</text>
                            @if ($hari > 1)
                                <text x="556" y="226" text-anchor="end" fill="currentColor" class="text-xs tabular-nums text-neutral-600">{{ $hari }}</text>
                            @endif

                            @foreach ($grafik['garis'] as $garis)
                                <polyline
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                    stroke-linejoin="round"
                                    @if ($garis['dasharray'] !== null) stroke-dasharray="{{ $garis['dasharray'] }}" @endif
                                    points="{{ $garis['points'] }}"
                                    class="{{ $garis['warna'] }}"
                                />
                                <text
                                    x="566"
                                    y="{{ number_format($garis['labelY'], 1, '.', '') }}"
                                    dominant-baseline="middle"
                                    fill="currentColor"
                                    class="text-xs font-bold tabular-nums text-neutral-700"
                                >{{ $garis['peringkat'] }}</text>
                            @endforeach
                        </svg>

                        <ol class="flex flex-wrap gap-x-4 gap-y-1 text-sm text-neutral-600">
                            @foreach ($grafik['garis'] as $garis)
                                <li wire:key="legenda-{{ $tabItem['id'] }}-{{ $garis['peringkat'] }}">
                                    <span class="font-semibold tabular-nums text-neutral-900">{{ $garis['peringkat'] }}.</span>
                                    <span class="[overflow-wrap:anywhere]">{{ $garis['nama'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </figure>
                @endif
            </div>
        @endforeach

        @if ($this->hambaAllah['jumlah'] > 0)
            <p x-bind:hidden="tab === 'istiqomah'" class="border-y border-neutral-200 py-4 font-semibold tabular-nums text-neutral-900">
                Hamba Allah: {{ $this->hambaAllah['jumlah'] }} sedekah, {{ Rupiah::format($this->hambaAllah['total']) }} {{ $labelPeriode }}
            </p>
        @endif
    </div>

    <p class="text-sm text-neutral-600">
        Hanya Sedekah QRIS di website yang dihitung.
    </p>
</div>
