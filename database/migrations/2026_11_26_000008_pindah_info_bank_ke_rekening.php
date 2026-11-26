<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rekening', function (Blueprint $table): void {
            $table->string('bank')->nullable()->after('jenis');
            $table->string('atas_nama')->nullable()->after('nomor');
        });

        $kanalPertamaPerRekening = [];

        DB::table('kanal_donasi')
            ->select('id', 'rekening_id', 'bank', 'nomor_rekening', 'atas_nama')
            ->orderBy('id')
            ->chunkById(500, function (Collection $kanals) use (&$kanalPertamaPerRekening): void {
                foreach ($kanals as $kanal) {
                    if (isset($kanalPertamaPerRekening[$kanal->rekening_id])) {
                        continue;
                    }

                    $nomor = trim((string) ($kanal->nomor_rekening ?? ''));
                    if ($nomor === '') {
                        continue;
                    }

                    $kanalPertamaPerRekening[$kanal->rekening_id] = $kanal;

                    $pembaruan = ['nomor' => $nomor];

                    $bank = trim((string) ($kanal->bank ?? ''));
                    if ($bank !== '') {
                        $pembaruan['bank'] = $bank;
                    }

                    $atasNama = trim((string) ($kanal->atas_nama ?? ''));
                    if ($atasNama !== '') {
                        $pembaruan['atas_nama'] = $atasNama;
                    }

                    DB::table('rekening')
                        ->where('id', $kanal->rekening_id)
                        ->update($pembaruan);
                }
            });

        Schema::table('kanal_donasi', function (Blueprint $table): void {
            $table->dropForeign(['kategori_id']);
            $table->dropColumn(['kategori_id', 'bank', 'nomor_rekening', 'atas_nama']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kanal_donasi', function (Blueprint $table): void {
            $table->foreignId('kategori_id')->nullable()->after('rekening_id')->constrained('kategori')->nullOnDelete();
            $table->string('bank')->nullable()->after('kategori_id');
            $table->string('nomor_rekening')->nullable()->after('bank');
            $table->string('atas_nama')->nullable()->after('nomor_rekening');
        });

        $rekeningMap = DB::table('rekening')
            ->select('id', 'bank', 'nomor', 'atas_nama')
            ->get()
            ->keyBy('id');

        DB::table('kanal_donasi')
            ->select('id', 'rekening_id')
            ->orderBy('id')
            ->chunkById(500, function (Collection $kanals) use ($rekeningMap): void {
                foreach ($kanals as $kanal) {
                    $rekening = $rekeningMap->get($kanal->rekening_id);
                    if ($rekening === null) {
                        continue;
                    }

                    DB::table('kanal_donasi')
                        ->where('id', $kanal->id)
                        ->update([
                            'bank' => $rekening->bank,
                            'nomor_rekening' => $rekening->nomor,
                            'atas_nama' => $rekening->atas_nama,
                        ]);
                }
            });

        Schema::table('rekening', function (Blueprint $table): void {
            $table->dropColumn(['bank', 'atas_nama']);
        });
    }
};
