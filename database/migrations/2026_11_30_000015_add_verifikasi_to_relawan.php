<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('relawan', function (Blueprint $table): void {
            $table->timestamp('diverifikasi_at')->nullable()->after('aktif');
            $table->foreignId('diverifikasi_oleh')->nullable()->after('diverifikasi_at')->constrained('users')->nullOnDelete();
        });

        DB::table('relawan')
            ->whereNull('diverifikasi_at')
            ->update(['diverifikasi_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        Schema::table('relawan', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('diverifikasi_oleh');
            $table->dropColumn('diverifikasi_at');
        });
    }
};
