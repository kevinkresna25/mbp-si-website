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
        Schema::table('jamaah', function (Blueprint $table): void {
            $table->string('wilayah', 20)->default('perlu_dicek')->index()->after('alamat');
            $table->boolean('wilayah_manual')->default(false)->after('wilayah');
        });

        DB::table('jamaah')
            ->select('id', 'di_bukit_palma', 'blok')
            ->chunkById(500, function (Collection $barisSet): void {
                foreach ($barisSet as $baris) {
                    if ((bool) $baris->di_bukit_palma) {
                        $blok = trim((string) ($baris->blok ?? ''));
                        $alamat = $blok !== '' ? "Bukit Palma Blok {$blok}" : 'Bukit Palma';

                        DB::table('jamaah')
                            ->where('id', $baris->id)
                            ->update([
                                'alamat' => $alamat,
                                'wilayah' => 'dalam_perum',
                                'wilayah_manual' => true,
                            ]);

                        continue;
                    }

                    DB::table('jamaah')
                        ->where('id', $baris->id)
                        ->update([
                            'wilayah' => 'luar_perum',
                            'wilayah_manual' => true,
                        ]);
                }
            });

        Schema::table('jamaah', function (Blueprint $table): void {
            $table->dropColumn(['di_bukit_palma', 'blok']);
            $table->string('jenis_kelamin')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jamaah', function (Blueprint $table): void {
            $table->boolean('di_bukit_palma')->default(false)->after('jenis_kelamin');
            $table->string('blok', 20)->nullable()->after('di_bukit_palma');
        });

        DB::table('jamaah')
            ->where('wilayah', 'dalam_perum')
            ->update(['di_bukit_palma' => true]);

        DB::table('jamaah')
            ->whereNull('jenis_kelamin')
            ->orWhere('jenis_kelamin', '')
            ->update(['jenis_kelamin' => 'laki_laki']);

        Schema::table('jamaah', function (Blueprint $table): void {
            $table->dropIndex(['wilayah']);
            $table->dropColumn(['wilayah', 'wilayah_manual']);
            $table->boolean('di_bukit_palma')->change();
            $table->string('jenis_kelamin')->nullable(false)->change();
        });
    }
};
