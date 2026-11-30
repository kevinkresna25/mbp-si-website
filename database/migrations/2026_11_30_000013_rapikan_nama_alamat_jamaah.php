<?php

use App\Support\Rapikan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('jamaah')
            ->select(['id', 'nama', 'alamat'])
            ->orderBy('id')
            ->chunkById(500, function (Collection $barisSet): void {
                foreach ($barisSet as $baris) {
                    $namaBaru = is_string($baris->nama) ? Rapikan::nama($baris->nama) : $baris->nama;
                    $alamatBaru = is_string($baris->alamat) ? Rapikan::alamat($baris->alamat) : $baris->alamat;

                    $namaKosong = is_string($baris->nama) && $namaBaru === '';
                    $alamatKosong = is_string($baris->alamat) && $baris->alamat !== '' && $alamatBaru === '';

                    if ($namaKosong || $alamatKosong || ($namaBaru === $baris->nama && $alamatBaru === $baris->alamat)) {
                        continue;
                    }

                    DB::table('jamaah')
                        ->where('id', $baris->id)
                        ->update([
                            'nama' => $namaBaru,
                            'alamat' => $alamatBaru,
                        ]);
                }
            });
    }

    public function down(): void {}
};
