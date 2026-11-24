<x-filament-panels::page>
    <style>
        .laporan-panel-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
        }
        .laporan-panel-pilih {
            min-width: 14rem;
            flex: 1 1 14rem;
            max-width: 20rem;
        }
        .laporan-panel-periode {
            margin: 0 0 1rem;
            font-size: 1.125rem;
            font-weight: 600;
        }
        .laporan-keuangan {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }
        .laporan-dana,
        .laporan-rekening {
            border: 1px solid #e4e4e7;
            border-radius: 0.75rem;
            background: #ffffff;
            padding: 1.25rem;
        }
        .dark .laporan-dana,
        .dark .laporan-rekening {
            border-color: rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.03);
        }
        .laporan-dana-judul {
            margin: 0 0 0.75rem;
            font-size: 1rem;
            font-weight: 600;
        }
        .laporan-tabel-bungkus {
            overflow-x: auto;
        }
        .laporan-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .laporan-caption {
            text-align: left;
            font-size: 0.75rem;
            color: #71717a;
            margin-bottom: 0.5rem;
        }
        .laporan-tabel th,
        .laporan-tabel td {
            padding: 0.5rem 0.75rem;
            border-bottom: 1px solid #f4f4f5;
            text-align: left;
            font-weight: 400;
        }
        .dark .laporan-tabel th,
        .dark .laporan-tabel td {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }
        .laporan-tabel thead th {
            border-bottom: 1px solid #d4d4d8;
            font-weight: 600;
        }
        .dark .laporan-tabel thead th {
            border-bottom-color: rgba(255, 255, 255, 0.16);
        }
        .laporan-angka {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .laporan-kelompok th {
            padding-top: 0.875rem;
            font-weight: 600;
            background: #fafafa;
        }
        .dark .laporan-kelompok th {
            background: rgba(255, 255, 255, 0.03);
        }
        .laporan-subbaris {
            padding-left: 1.5rem !important;
        }
        .laporan-nihil {
            color: #71717a;
            font-style: italic;
        }
        .laporan-subtotal th,
        .laporan-subtotal td {
            font-weight: 600;
            border-top: 1px solid #e4e4e7;
        }
        .dark .laporan-subtotal th,
        .dark .laporan-subtotal td {
            border-top-color: rgba(255, 255, 255, 0.14);
        }
        .laporan-total th,
        .laporan-total td {
            font-weight: 700;
            border-top: 2px solid #a1a1aa;
            border-bottom: none;
            padding-top: 0.65rem;
        }
    </style>

    <x-filament::section>
        <div class="laporan-panel-toolbar">
            <div class="laporan-panel-pilih">
                {{ $this->form }}
            </div>

            <div>
                <x-filament::badge :color="$this->sudahTutupBuku ? 'success' : 'warning'">
                    {{ $this->sudahTutupBuku ? 'Sudah Tutup Buku' : 'Belum Tutup Buku' }}
                </x-filament::badge>
            </div>
        </div>
    </x-filament::section>

    <div>
        <h2 class="laporan-panel-periode">Laporan Keuangan {{ $this->laporan['periode'] }}</h2>

        @include('keuangan.laporan', ['laporan' => $this->laporan])
    </div>
</x-filament-panels::page>
