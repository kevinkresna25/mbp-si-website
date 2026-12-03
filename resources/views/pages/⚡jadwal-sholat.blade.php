<?php

use App\Support\JadwalSholat;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Jadwal Sholat')] class extends Component
{
    /**
     * @var array<string, string>
     */
    public const array WAKTU = [
        'imsak' => 'Imsak',
        'subuh' => 'Subuh',
        'terbit' => 'Terbit',
        'dzuhur' => 'Zuhur',
        'ashar' => 'Asar',
        'maghrib' => 'Maghrib',
        'isya' => 'Isya',
    ];

    /**
     * @var list<string>
     */
    private const array WAKTU_TAMBAHAN = ['imsak', 'terbit'];

    private const int BATAS_BULAN = 12;

    #[Url]
    public ?string $bulan = null;

    #[Computed]
    public function hariIni(): CarbonImmutable
    {
        return now('Asia/Jakarta')->toImmutable()->startOfDay();
    }

    #[Computed]
    public function bulanTampil(): CarbonImmutable
    {
        $berjalan = $this->hariIni->startOfMonth();

        if ($this->bulan === null || preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $this->bulan, $cocok) !== 1) {
            return $berjalan;
        }

        $diminta = CarbonImmutable::create((int) $cocok[1], (int) $cocok[2], 1, 0, 0, 0, 'Asia/Jakarta');
        $batasBawah = $berjalan->subMonths(self::BATAS_BULAN);
        $batasAtas = $berjalan->addMonths(self::BATAS_BULAN);

        if ($diminta->lt($batasBawah)) {
            return $batasBawah;
        }

        if ($diminta->gt($batasAtas)) {
            return $batasAtas;
        }

        return $diminta;
    }

    #[Computed]
    public function bulanSebelum(): CarbonImmutable
    {
        return $this->bulanTampil->subMonth();
    }

    #[Computed]
    public function bulanSesudah(): CarbonImmutable
    {
        return $this->bulanTampil->addMonth();
    }

    #[Computed]
    public function bisaSebelum(): bool
    {
        return $this->bulanSebelum->gte($this->hariIni->startOfMonth()->subMonths(self::BATAS_BULAN));
    }

    #[Computed]
    public function bisaSesudah(): bool
    {
        return $this->bulanSesudah->lte($this->hariIni->startOfMonth()->addMonths(self::BATAS_BULAN));
    }

    /**
     * @return list<array{
     *     tanggal: string,
     *     hariSingkat: string,
     *     angkaHari: int,
     *     judul: string,
     *     label: ?string,
     *     ariaLabel: string,
     *     hariIni: bool,
     *     jumat: bool,
     *     jadwal: array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string},
     * }>
     */
    #[Computed]
    public function tujuhHari(): array
    {
        $hasil = [];

        for ($i = 0; $i < 7; $i++) {
            $tanggal = $this->hariIni->addDays($i)->locale('id');
            $judul = $tanggal->translatedFormat('l, j F');
            $hariIni = $i === 0;

            $hasil[] = [
                'tanggal' => $tanggal->format('Y-m-d'),
                'hariSingkat' => $tanggal->translatedFormat('D'),
                'angkaHari' => $tanggal->day,
                'judul' => $judul,
                'label' => match ($i) {
                    0 => 'Hari ini',
                    1 => 'Besok',
                    default => null,
                },
                'ariaLabel' => $hariIni ? "{$judul}, hari ini" : $judul,
                'hariIni' => $hariIni,
                'jumat' => $tanggal->isFriday(),
                'jadwal' => JadwalSholat::hari($tanggal),
            ];
        }

        return $hasil;
    }

    /**
     * @return array{
     *     hariIni: string,
     *     hari: list<array{
     *         tanggal: string,
     *         jadwal: array{imsak: string, subuh: string, terbit: string, zuhur: string, asar: string, maghrib: string, isya: string},
     *     }>,
     * }
     */
    #[Computed]
    public function dataJs(): array
    {
        return [
            'hariIni' => $this->hariIni->format('Y-m-d'),
            'hari' => array_map(
                static fn (array $hari): array => [
                    'tanggal' => $hari['tanggal'],
                    'jadwal' => [
                        'imsak' => $hari['jadwal']['imsak'],
                        'subuh' => $hari['jadwal']['subuh'],
                        'terbit' => $hari['jadwal']['terbit'],
                        'zuhur' => $hari['jadwal']['dzuhur'],
                        'asar' => $hari['jadwal']['ashar'],
                        'maghrib' => $hari['jadwal']['maghrib'],
                        'isya' => $hari['jadwal']['isya'],
                    ],
                ],
                $this->tujuhHari,
            ),
        ];
    }

    /**
     * @return list<array{
     *     tanggal: string,
     *     angkaHari: int,
     *     hariSingkat: string,
     *     jumat: bool,
     *     kini: bool,
     *     lalu: bool,
     *     jadwal: array{imsak: string, subuh: string, terbit: string, dzuhur: string, ashar: string, maghrib: string, isya: string},
     * }>
     */
    #[Computed]
    public function barisBulan(): array
    {
        $hariIniKey = $this->hariIni->format('Y-m-d');
        $jadwalBulan = JadwalSholat::bulan($this->bulanTampil->year, $this->bulanTampil->month);
        $hasil = [];

        foreach ($jadwalBulan as $tanggalKey => $jadwalHarian) {
            $tanggalBaris = CarbonImmutable::parse($tanggalKey, 'Asia/Jakarta')->locale('id');

            $hasil[] = [
                'tanggal' => $tanggalKey,
                'angkaHari' => $tanggalBaris->day,
                'hariSingkat' => $tanggalBaris->translatedFormat('D'),
                'jumat' => $tanggalBaris->isFriday(),
                'kini' => $tanggalKey === $hariIniKey,
                'lalu' => $tanggalKey < $hariIniKey,
                'jadwal' => $jadwalHarian,
            ];
        }

        return $hasil;
    }

    public function namaWaktu(string $kunci, bool $jumat): string
    {
        if ($kunci === 'dzuhur' && $jumat) {
            return 'Jumat';
        }

        return self::WAKTU[$kunci];
    }

    public function waktuTambahan(string $kunci): bool
    {
        return in_array($kunci, self::WAKTU_TAMBAHAN, true);
    }
};
?>

@php
    $namaBulanTampil = $this->bulanTampil->locale('id')->translatedFormat('F Y');
    $namaBulanSebelum = $this->bulanSebelum->locale('id')->translatedFormat('F');
    $namaBulanSebelumLengkap = $this->bulanSebelum->locale('id')->translatedFormat('F Y');
    $namaBulanSesudah = $this->bulanSesudah->locale('id')->translatedFormat('F');
    $namaBulanSesudahLengkap = $this->bulanSesudah->locale('id')->translatedFormat('F Y');
@endphp

<div class="jadwal" x-data="jadwalSholat(@js($this->dataJs))">
    <div class="jadwal-judul">
        <h1>Jadwal Sholat</h1>
        <p>{{ config('masjid.nama') }}, Surabaya · WIB</p>
    </div>

    <div class="jadwal-susun">
        <section class="jadwal-harian" aria-label="Jadwal harian">
            <div class="jadwal-strip" role="group" aria-label="Pilih tanggal">
                @foreach ($this->tujuhHari as $hari)
                    <button
                        type="button"
                        data-tanggal="{{ $hari['tanggal'] }}"
                        aria-pressed="{{ $hari['hariIni'] ? 'true' : 'false' }}"
                        aria-label="{{ $hari['ariaLabel'] }}"
                        @if ($hari['hariIni']) class="kini" @endif
                    >
                        <span class="h">{{ $hari['hariSingkat'] }}</span>
                        <span class="t angka">{{ $hari['angkaHari'] }}</span>
                    </button>
                @endforeach
            </div>

            @foreach ($this->tujuhHari as $hari)
                <section
                    class="jadwal-hari"
                    data-tanggal="{{ $hari['tanggal'] }}"
                    aria-labelledby="jadwal-hari-{{ $hari['tanggal'] }}"
                    @if (! $hari['hariIni']) hidden @endif
                >
                    <h2 id="jadwal-hari-{{ $hari['tanggal'] }}">
                        {{ $hari['judul'] }}@if ($hari['label'] !== null) <span>{{ $hari['label'] }}</span>@endif
                    </h2>

                    <ol class="jadwal-waktu">
                        @foreach (self::WAKTU as $kunci => $labelWaktu)
                            <li
                                data-waktu="{{ $kunci }}"
                                data-jam="{{ $hari['jadwal'][$kunci] }}"
                                @if ($this->waktuTambahan($kunci)) class="tambahan" @endif
                                style="--i: {{ $loop->index }}"
                            >
                                <span class="lampu" aria-hidden="true"></span>
                                <span>
                                    <span class="nama-w">{{ $this->namaWaktu($kunci, $hari['jumat']) }}</span>
                                    <span class="sisa" hidden></span>
                                </span>
                                <time class="jam-w angka">{{ $hari['jadwal'][$kunci] }}</time>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endforeach
        </section>

        <section class="jadwal-bulan" aria-labelledby="judul-bulan">
            <div class="jadwal-cetak-kepala">
                <img src="{{ asset('images/logo-mbp.webp') }}" alt="">
                <div>
                    <b>{{ config('masjid.nama') }}</b>
                    <span>Jadwal Sholat {{ $namaBulanTampil }} · WIB</span>
                </div>
            </div>

            <div class="jadwal-bulan-kepala">
                <h2 id="judul-bulan">{{ $namaBulanTampil }}</h2>
                <button type="button" class="jadwal-pil" data-cetak>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 9V3h10v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>
                    Cetak
                </button>
            </div>

            <nav class="jadwal-geser" aria-label="Bulan lain">
                @if ($this->bisaSebelum)
                    <a
                        href="?bulan={{ $this->bulanSebelum->format('Y-m') }}"
                        wire:navigate
                        class="jadwal-pil"
                        aria-label="Jadwal {{ $namaBulanSebelumLengkap }}"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        {{ $namaBulanSebelum }}
                    </a>
                @else
                    <span class="jadwal-pil" aria-disabled="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                        {{ $namaBulanSebelum }}
                    </span>
                @endif

                @if ($this->bisaSesudah)
                    <a
                        href="?bulan={{ $this->bulanSesudah->format('Y-m') }}"
                        wire:navigate
                        class="jadwal-pil"
                        aria-label="Jadwal {{ $namaBulanSesudahLengkap }}"
                    >
                        {{ $namaBulanSesudah }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </a>
                @else
                    <span class="jadwal-pil" aria-disabled="true">
                        {{ $namaBulanSesudah }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                    </span>
                @endif
            </nav>

            <p class="jadwal-petunjuk">Ketuk tanggal untuk melihat Imsak dan Terbit.</p>

            <table aria-labelledby="judul-bulan">
                <thead>
                    <tr>
                        <th scope="col">Tanggal</th>
                        @foreach (self::WAKTU as $kunci => $labelWaktu)
                            <th scope="col" @if ($this->waktuTambahan($kunci)) class="ekstra" @endif>{{ $labelWaktu }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->barisBulan as $baris)
                        <tr
                            @class([
                                'jumat' => $baris['jumat'],
                                'kini' => $baris['kini'],
                                'lalu' => $baris['lalu'],
                            ])
                            @if ($baris['kini']) aria-current="date" @endif
                        >
                            <th scope="row">
                                <button
                                    type="button"
                                    class="tgl-btn"
                                    aria-expanded="false"
                                    aria-controls="rinci-{{ $baris['tanggal'] }}"
                                >
                                    <b class="angka">{{ $baris['angkaHari'] }}</b><span>{{ $baris['hariSingkat'] }}</span>
                                </button>
                            </th>
                            @foreach (self::WAKTU as $kunci => $labelWaktu)
                                <td @class(['ekstra' => $this->waktuTambahan($kunci), 'angka'])>{{ $baris['jadwal'][$kunci] }}</td>
                            @endforeach
                        </tr>
                        <tr class="jadwal-rinci" id="rinci-{{ $baris['tanggal'] }}" hidden>
                            <td colspan="8">Imsak <b class="angka">{{ $baris['jadwal']['imsak'] }}</b> · Terbit <b class="angka">{{ $baris['jadwal']['terbit'] }}</b></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="jadwal-cara">
                Dihitung untuk lokasi {{ config('masjid.nama') }} (Subuh 20°, Isya 18°, Asar mazhab Syafi'i), sudah disesuaikan pengurus.
            </p>
        </section>
    </div>
</div>
