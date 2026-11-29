<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('relawan', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('nomor')->unique();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('sumbangan_relawan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('relawan_id')->constrained('relawan')->restrictOnDelete();
            $table->foreignId('transaksi_id')->unique()->constrained('transaksi')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->unsignedBigInteger('hak');
            $table->string('jalur', 20);
            $table->string('status')->index();
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('dijawab_at')->nullable();
            $table->timestamps();
        });

        Schema::create('klaim_relawan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('relawan_id')->constrained('relawan')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedBigInteger('nominal');
            $table->string('bukti');
            $table->text('catatan')->nullable();
            $table->string('status')->index();
            $table->string('alasan_tolak')->nullable();
            $table->foreignId('sumbangan_relawan_id')->nullable()->unique()->constrained('sumbangan_relawan')->restrictOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('diputuskan_at')->nullable();
            $table->timestamps();
        });

        Schema::create('pengajuan_pencairan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('relawan_id')->constrained('relawan')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->string('status')->index();
            $table->string('alasan_tolak')->nullable();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('diputuskan_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengajuan_pencairan');
        Schema::dropIfExists('klaim_relawan');
        Schema::dropIfExists('sumbangan_relawan');
        Schema::dropIfExists('relawan');
    }
};
