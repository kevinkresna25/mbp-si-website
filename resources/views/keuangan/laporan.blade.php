@use('App\Support\Rupiah')

<div class="laporan-keuangan">
    @foreach ($laporan['dana'] as $dana)
        @if (
            $dana['saldo_awal_bulan'] === 0
            && $dana['saldo_awal_peralihan'] === 0
            && $dana['total_pemasukan'] === 0
            && $dana['total_pengeluaran'] === 0
            && $dana['pindah_dana_masuk'] === 0
            && $dana['pindah_dana_keluar'] === 0
            && $dana['saldo_akhir_bulan'] === 0
            && $dana['pemasukan'] === []
            && $dana['pengeluaran'] === []
        )
            <p class="laporan-nihil">{{ $dana['nama'] }}: tidak ada transaksi bulan ini.</p>
        @else
            <section class="laporan-dana" aria-labelledby="laporan-dana-{{ $dana['id'] }}">
                <h3 id="laporan-dana-{{ $dana['id'] }}" class="laporan-dana-judul">{{ $dana['nama'] }}</h3>

                <div class="laporan-tabel-bungkus">
                    <table class="laporan-tabel">
                        <caption class="laporan-caption">
                            Ringkasan keuangan {{ $dana['nama'] }} bulan {{ $laporan['periode'] }}
                        </caption>
                        <thead>
                            <tr>
                                <th scope="col">Uraian</th>
                                <th scope="col" class="laporan-angka">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <th scope="row">Saldo Awal Bulan</th>
                                <td class="laporan-angka">{{ Rupiah::format($dana['saldo_awal_bulan']) }}</td>
                            </tr>

                            @if ($dana['saldo_awal_peralihan'] !== 0)
                                <tr>
                                    <th scope="row">Saldo Awal Peralihan</th>
                                    <td class="laporan-angka">{{ Rupiah::format($dana['saldo_awal_peralihan']) }}</td>
                                </tr>
                            @endif

                            <tr class="laporan-kelompok">
                                <th scope="colgroup" colspan="2">Pemasukan</th>
                            </tr>
                            @forelse ($dana['pemasukan'] as $item)
                                <tr>
                                    <th scope="row" class="laporan-subbaris">{{ $item['kategori'] }}</th>
                                    <td class="laporan-angka">{{ Rupiah::format($item['jumlah']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="laporan-subbaris laporan-nihil">Tidak ada pemasukan.</td>
                                </tr>
                            @endforelse
                            <tr class="laporan-subtotal">
                                <th scope="row">Total Pemasukan</th>
                                <td class="laporan-angka">{{ Rupiah::format($dana['total_pemasukan']) }}</td>
                            </tr>

                            <tr class="laporan-kelompok">
                                <th scope="colgroup" colspan="2">Pengeluaran</th>
                            </tr>
                            @forelse ($dana['pengeluaran'] as $item)
                                <tr>
                                    <th scope="row" class="laporan-subbaris">{{ $item['kategori'] }}</th>
                                    <td class="laporan-angka">{{ Rupiah::format($item['jumlah']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="laporan-subbaris laporan-nihil">Tidak ada pengeluaran.</td>
                                </tr>
                            @endforelse
                            <tr class="laporan-subtotal">
                                <th scope="row">Total Pengeluaran</th>
                                <td class="laporan-angka">{{ Rupiah::format($dana['total_pengeluaran']) }}</td>
                            </tr>

                            @if ($dana['pindah_dana_masuk'] !== 0)
                                <tr>
                                    <th scope="row">Pindah Dana Masuk</th>
                                    <td class="laporan-angka">{{ Rupiah::format($dana['pindah_dana_masuk']) }}</td>
                                </tr>
                            @endif

                            @if ($dana['pindah_dana_keluar'] !== 0)
                                <tr>
                                    <th scope="row">Pindah Dana Keluar</th>
                                    <td class="laporan-angka">{{ Rupiah::format($dana['pindah_dana_keluar']) }}</td>
                                </tr>
                            @endif
                        </tbody>
                        <tfoot>
                            <tr class="laporan-total">
                                <th scope="row">Saldo Akhir Bulan</th>
                                <td class="laporan-angka">{{ Rupiah::format($dana['saldo_akhir_bulan']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        @endif
    @endforeach

    <section class="laporan-rekening" aria-labelledby="laporan-rekening-judul">
        <h3 id="laporan-rekening-judul" class="laporan-dana-judul">Saldo per Rekening</h3>

        @if ($laporan['rekening'] === [])
            <p class="laporan-nihil">Belum ada saldo rekening pada akhir {{ $laporan['periode'] }}.</p>
        @else
            <div class="laporan-tabel-bungkus">
                <table class="laporan-tabel">
                    <caption class="laporan-caption">
                        Rincian saldo per Dana dan Rekening pada akhir {{ $laporan['periode'] }}
                    </caption>
                    <thead>
                        <tr>
                            <th scope="col">Dana</th>
                            <th scope="col">Rekening</th>
                            <th scope="col" class="laporan-angka">Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($laporan['rekening'] as $baris)
                            <tr>
                                <th scope="row">{{ $baris['dana'] }}</th>
                                <td>{{ $baris['rekening'] }}</td>
                                <td class="laporan-angka">{{ Rupiah::format($baris['saldo']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
