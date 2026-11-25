@use('App\Support\BarisImpor')

<x-filament-panels::page>
    <style>
        .impor-jamaah-langkah {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
        .impor-jamaah-petunjuk {
            margin: 0;
            font-size: 0.875rem;
            color: #52525b;
        }
        .dark .impor-jamaah-petunjuk {
            color: #a1a1aa;
        }
        .impor-jamaah-aksi-periksa {
            margin-top: 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
        }
        .impor-jamaah-ringkasan {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        .impor-jamaah-tabel-bungkus {
            overflow-x: auto;
        }
        .impor-jamaah-tabel-bungkus:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 2px;
            border-radius: 0.25rem;
        }
        .impor-jamaah-tabel {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
        }
        .impor-jamaah-caption {
            text-align: left;
            font-size: 0.75rem;
            color: #52525b;
            margin-bottom: 0.5rem;
        }
        .dark .impor-jamaah-caption {
            color: #a1a1aa;
        }
        .impor-jamaah-tabel th,
        .impor-jamaah-tabel td {
            padding: 0.5rem 0.75rem;
            border-bottom: 1px solid #f4f4f5;
            text-align: left;
            vertical-align: top;
            font-weight: 400;
        }
        .dark .impor-jamaah-tabel th,
        .dark .impor-jamaah-tabel td {
            border-bottom-color: rgba(255, 255, 255, 0.08);
        }
        .impor-jamaah-tabel thead th {
            border-bottom: 1px solid #d4d4d8;
            font-weight: 600;
            white-space: nowrap;
        }
        .dark .impor-jamaah-tabel thead th {
            border-bottom-color: rgba(255, 255, 255, 0.16);
        }
        .impor-jamaah-angka {
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }
        .impor-jamaah-alasan {
            margin: 0;
            padding-left: 1rem;
        }
        .impor-jamaah-pilih-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 2.75rem;
            min-height: 2.75rem;
            cursor: pointer;
        }
        .impor-jamaah-pilih-label--nonaktif {
            cursor: not-allowed;
        }
        .impor-jamaah-checkbox {
            width: 1.125rem;
            height: 1.125rem;
            accent-color: #8c6417;
            cursor: inherit;
        }
        .impor-jamaah-checkbox:disabled {
            opacity: 0.45;
        }
        .impor-jamaah-checkbox:focus-visible {
            outline: 2px solid currentColor;
            outline-offset: 2px;
        }
        .impor-jamaah-simpan {
            margin-top: 1rem;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.75rem;
        }
    </style>

    <div class="sr-only" role="status" aria-live="polite">{{ $this->statusPengumuman }}</div>

    <x-filament::section heading="Unggah Berkas CSV">
        <div class="impor-jamaah-langkah">
            <p class="impor-jamaah-petunjuk">
                Unduh contoh berkas bila perlu, lalu unggah berkas CSV (maksimal 1 MB, paling banyak 2.000 baris).
            </p>
            <x-filament::button
                type="button"
                color="gray"
                size="sm"
                icon="heroicon-o-arrow-down-tray"
                wire:click="unduhContoh"
            >
                Unduh contoh CSV
            </x-filament::button>
        </div>

        <form wire:submit="periksa">
            {{ $this->form }}

            <div class="impor-jamaah-aksi-periksa">
                <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                    Periksa
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    @if ($this->sudahDiperiksa)
        <x-filament::section heading="Pratinjau Data Jamaah">
            <div class="impor-jamaah-ringkasan">
                <x-filament::badge color="success">
                    Siap: {{ $this->ringkasanStatus['siap'] }}
                </x-filament::badge>
                <x-filament::badge color="warning">
                    Mungkin sama: {{ $this->ringkasanStatus['mungkin_sama'] }}
                </x-filament::badge>
                <x-filament::badge color="danger">
                    Salah: {{ $this->ringkasanStatus['salah'] }}
                </x-filament::badge>
            </div>

            <div
                class="impor-jamaah-tabel-bungkus"
                role="region"
                tabindex="0"
                aria-label="Tabel pratinjau data Jamaah"
            >
                <table class="impor-jamaah-tabel">
                    <caption class="impor-jamaah-caption">
                        Daftar baris CSV yang diperiksa sebelum disimpan ke data Jamaah
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Pilih</th>
                            <th scope="col">Baris</th>
                            <th scope="col">Nama</th>
                            <th scope="col">Alamat</th>
                            <th scope="col">Nomor WhatsApp</th>
                            <th scope="col">Jenis kelamin</th>
                            <th scope="col">Status</th>
                            <th scope="col">Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($this->pratinjau as $baris)
                            @php
                                $checkboxId = 'impor-baris-'.$baris['nomor'];
                                $tidakBisaDipilih = $baris['status'] === BarisImpor::STATUS_SALAH;
                                $namaLabel = $baris['nama'] !== '' ? $baris['nama'] : 'baris '.$baris['nomor'];
                                $teksLabel = $tidakBisaDipilih
                                    ? "Baris {$baris['nomor']} ({$namaLabel}) tidak dapat dipilih karena ada kesalahan"
                                    : "Pilih {$namaLabel} (baris {$baris['nomor']})";
                            @endphp
                            <tr wire:key="impor-baris-{{ $baris['nomor'] }}">
                                <td>
                                    <label
                                        for="{{ $checkboxId }}"
                                        @class([
                                            'impor-jamaah-pilih-label',
                                            'impor-jamaah-pilih-label--nonaktif' => $tidakBisaDipilih,
                                        ])
                                    >
                                        <input
                                            id="{{ $checkboxId }}"
                                            type="checkbox"
                                            value="{{ $baris['nomor'] }}"
                                            wire:model="barisDipilih"
                                            @disabled($tidakBisaDipilih)
                                            class="impor-jamaah-checkbox"
                                        />
                                        <span class="sr-only">{{ $teksLabel }}</span>
                                    </label>
                                </td>
                                <td class="impor-jamaah-angka">{{ $baris['nomor'] }}</td>
                                <th scope="row">{{ $baris['nama'] !== '' ? $baris['nama'] : '—' }}</th>
                                <td>{{ $baris['alamat'] !== '' ? $baris['alamat'] : '—' }}</td>
                                <td class="impor-jamaah-angka">{{ $baris['no_wa'] ?? '—' }}</td>
                                <td>{{ $baris['jenis_kelamin'] ?? '—' }}</td>
                                <td>
                                    @if ($baris['status'] === BarisImpor::STATUS_SIAP)
                                        <x-filament::badge color="success">Siap</x-filament::badge>
                                    @elseif ($baris['status'] === BarisImpor::STATUS_MUNGKIN_SAMA)
                                        <x-filament::badge color="warning">Mungkin sama</x-filament::badge>
                                    @else
                                        <x-filament::badge color="danger">Salah</x-filament::badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($baris['alasan'] === [])
                                        —
                                    @elseif (count($baris['alasan']) === 1)
                                        {{ $baris['alasan'][0] }}
                                    @else
                                        <ul class="impor-jamaah-alasan">
                                            @foreach ($baris['alasan'] as $alasan)
                                                <li>{{ $alasan }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="impor-jamaah-simpan">
                <x-filament::button
                    type="button"
                    icon="heroicon-o-check"
                    wire:click="impor"
                >
                    <span x-text="'Impor ' + (Array.isArray($wire.barisDipilih) ? $wire.barisDipilih.length : Object.keys($wire.barisDipilih ?? {}).length) + ' jamaah'">Impor {{ $this->jumlahDipilih }} jamaah</span>
                </x-filament::button>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
