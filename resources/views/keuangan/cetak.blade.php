@php
    $alamatMasjid = \App\Support\ProfilMasjid::ambil()['alamat'];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Laporan Keuangan {{ $laporan['periode'] }} — {{ config('masjid.nama') }}</title>
        <style>
            * {
                box-sizing: border-box;
            }
            body {
                margin: 0;
                padding: 2rem 1.5rem;
                font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
                font-size: 14px;
                line-height: 1.5;
                color: #171717;
                background: #ffffff;
            }
            .cetak-halaman {
                max-width: 820px;
                margin: 0 auto;
            }
            .cetak-kepala {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 1rem;
                border-bottom: 2px solid #171717;
                padding-bottom: 1rem;
                margin-bottom: 1.5rem;
            }
            .cetak-masjid {
                margin: 0;
                font-size: 1rem;
                font-weight: 700;
            }
            .cetak-alamat {
                margin: 0.15rem 0 0;
                font-size: 0.85rem;
                color: #525252;
            }
            .cetak-judul {
                margin: 0.75rem 0 0.25rem;
                font-size: 1.35rem;
                font-weight: 700;
            }
            .cetak-status {
                display: inline-block;
                margin-top: 0.25rem;
                padding: 0.15rem 0.6rem;
                border: 1px solid #a3a3a3;
                border-radius: 4px;
                font-size: 0.8rem;
                font-weight: 600;
            }
            .btn-cetak {
                padding: 0.5rem 1rem;
                border: 1px solid #171717;
                border-radius: 6px;
                background: #171717;
                color: #ffffff;
                font-size: 0.875rem;
                font-weight: 600;
                cursor: pointer;
            }
            .btn-cetak:hover {
                background: #404040;
            }
            .btn-cetak:focus-visible {
                outline: 2px solid #171717;
                outline-offset: 2px;
            }
            .laporan-keuangan {
                display: flex;
                flex-direction: column;
                gap: 1.5rem;
            }
            .laporan-dana,
            .laporan-rekening {
                border: 1px solid #d4d4d4;
                border-radius: 6px;
                padding: 1rem;
                break-inside: avoid;
            }
            .laporan-dana-judul {
                margin: 0 0 0.75rem;
                font-size: 1.05rem;
                font-weight: 700;
            }
            .laporan-tabel-bungkus {
                overflow-x: auto;
            }
            .laporan-tabel {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.9rem;
            }
            .laporan-caption {
                text-align: left;
                font-size: 0.8rem;
                color: #525252;
                margin-bottom: 0.5rem;
            }
            .laporan-tabel th,
            .laporan-tabel td {
                padding: 0.4rem 0.5rem;
                border-bottom: 1px solid #e5e5e5;
                text-align: left;
                font-weight: 400;
            }
            .laporan-tabel thead th {
                border-bottom: 1.5px solid #a3a3a3;
                font-weight: 600;
                color: #404040;
            }
            .laporan-angka {
                text-align: right !important;
                font-variant-numeric: tabular-nums;
                white-space: nowrap;
            }
            .laporan-kelompok th {
                padding-top: 0.75rem;
                font-weight: 600;
                background: #fafafa;
            }
            .laporan-subbaris {
                padding-left: 1.25rem !important;
            }
            .laporan-nihil {
                color: #737373;
                font-style: italic;
            }
            .laporan-subtotal th,
            .laporan-subtotal td {
                font-weight: 600;
                border-top: 1px solid #d4d4d4;
            }
            .laporan-total th,
            .laporan-total td {
                font-weight: 700;
                border-top: 2px solid #171717;
                border-bottom: none;
                padding-top: 0.6rem;
            }
            @media print {
                body {
                    padding: 0;
                }
                .no-print {
                    display: none !important;
                }
                .laporan-dana,
                .laporan-rekening {
                    border-color: #a3a3a3;
                }
            }
        </style>
    </head>
    <body>
        <main class="cetak-halaman">
            <header class="cetak-kepala">
                <div>
                    <p class="cetak-masjid">{{ config('masjid.nama') }}</p>
                    @if (filled($alamatMasjid))
                        <p class="cetak-alamat">{{ $alamatMasjid }}</p>
                    @endif
                    <h1 class="cetak-judul">Laporan Keuangan {{ $laporan['periode'] }}</h1>
                    <span class="cetak-status">
                        {{ $sudahTutupBuku ? 'Sudah Tutup Buku' : 'Belum Tutup Buku' }}
                    </span>
                </div>
                <button type="button" onclick="window.print()" class="btn-cetak no-print">
                    Cetak
                </button>
            </header>

            @include('keuangan.laporan', ['laporan' => $laporan])
        </main>
    </body>
</html>
