@use('Carbon\CarbonImmutable')

<x-filament-panels::page>
    <style>
        .tutup-buku-tabel-bungkus {
            overflow-x: auto;
        }
        .tutup-buku-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .tutup-buku-caption {
            text-align: left;
            font-size: 0.75rem;
            color: #71717a;
            margin-bottom: 0.5rem;
        }
        .tutup-buku-tabel th,
        .tutup-buku-tabel td {
            padding: 0.5rem 0.75rem;
            border-bottom: 1px solid #f4f4f5;
            text-align: left;
            font-weight: 400;
        }
        .dark .tutup-buku-tabel th,
        .dark .tutup-buku-tabel td {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }
        .tutup-buku-tabel thead th {
            border-bottom: 1px solid #d4d4d8;
            font-weight: 600;
        }
        .dark .tutup-buku-tabel thead th {
            border-bottom-color: rgba(255, 255, 255, 0.16);
        }
        .tutup-buku-teks {
            margin: 0;
            font-size: 0.9rem;
        }
        .tutup-buku-kosong {
            margin: 0;
            font-size: 0.875rem;
            color: #71717a;
        }
    </style>

    <x-filament::section heading="Bulan yang Dapat Ditutup">
        @if ($this->namaPeriodeBisaDitutup !== null)
            <p class="tutup-buku-teks">
                Bulan yang bisa ditutup sekarang: <strong>{{ $this->namaPeriodeBisaDitutup }}</strong>.
            </p>
        @else
            <p class="tutup-buku-kosong">Belum ada bulan yang bisa ditutup.</p>
        @endif
    </x-filament::section>

    <x-filament::section heading="Daftar Bulan yang Sudah Ditutup">
        @if ($this->riwayatTutupBuku->isEmpty())
            <p class="tutup-buku-kosong">Belum ada bulan yang ditutup.</p>
        @else
            <div class="tutup-buku-tabel-bungkus">
                <table class="tutup-buku-tabel">
                    <caption class="tutup-buku-caption">
                        Riwayat bulan keuangan yang sudah Tutup Buku
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Tahun</th>
                            <th scope="col">Bulan</th>
                            <th scope="col">Ditutup Oleh</th>
                            <th scope="col">Waktu Tutup Buku</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->riwayatTutupBuku as $item)
                            @php
                                $timezone = config('app.timezone');
                                $namaBulan = CarbonImmutable::create($item->tahun, $item->bulan, 1, 0, 0, 0, $timezone)
                                    ->locale('id')
                                    ->translatedFormat('F');
                                $waktu = $item->created_at?->timezone($timezone)->locale('id')->translatedFormat('d F Y H:i');
                            @endphp
                            <tr>
                                <td>{{ $item->tahun }}</td>
                                <th scope="row">{{ $namaBulan }}</th>
                                <td>{{ $item->penutup?->name ?? '—' }}</td>
                                <td>{{ $waktu !== null ? $waktu.' WIB' : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
