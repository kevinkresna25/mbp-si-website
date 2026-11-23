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
        Schema::create('dana', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('kode')->nullable()->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('rekening', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('jenis');
            $table->string('nomor')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('jenis');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['nama', 'jenis']);
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis');
            $table->string('arah');
            $table->foreignId('dana_id')->constrained('dana')->restrictOnDelete();
            $table->foreignId('rekening_id')->constrained('rekening')->restrictOnDelete();
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->text('keterangan')->nullable();
            $table->string('bukti')->nullable();
            $table->foreignId('pasangan_id')->nullable()->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('rujukan_id')->nullable()->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->dateTime('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('alasan_batal')->nullable();
            $table->timestamps();

            $table->index(['dana_id', 'rekening_id']);
            $table->index('tanggal');
        });

        Schema::create('tutup_buku', function (Blueprint $table) {
            $table->id();
            $table->smallInteger('tahun');
            $table->tinyInteger('bulan');
            $table->foreignId('ditutup_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['tahun', 'bulan']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutup_buku');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('rekening');
        Schema::dropIfExists('dana');
    }
};
