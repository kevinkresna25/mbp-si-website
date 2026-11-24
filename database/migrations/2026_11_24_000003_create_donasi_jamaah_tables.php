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
        Schema::create('kanal_donasi', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->foreignId('dana_id')->constrained('dana')->restrictOnDelete();
            $table->foreignId('rekening_id')->constrained('rekening')->restrictOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->restrictOnDelete();
            $table->string('bank')->nullable();
            $table->string('nomor_rekening')->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('qris')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kampanye', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->text('keterangan')->nullable();
            $table->foreignId('dana_id')->constrained('dana')->restrictOnDelete();
            $table->unsignedBigInteger('target');
            $table->unsignedBigInteger('terkumpul_awal')->default(0);
            $table->date('mulai');
            $table->date('selesai')->nullable();
            $table->string('gambar')->nullable();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('jamaah', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('nama');
            $table->string('no_wa', 20)->nullable()->index();
            $table->string('jenis_kelamin');
            $table->boolean('di_bukit_palma');
            $table->string('blok', 20)->nullable();
            $table->string('alamat', 255)->nullable();
            $table->string('email')->nullable()->unique();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('konfirmasi_donasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('kanal_donasi_id')->constrained('kanal_donasi')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal_transfer');
            $table->string('bukti');
            $table->text('catatan')->nullable();
            $table->string('status')->index();
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('diverifikasi_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('konfirmasi_donasi');
        Schema::dropIfExists('jamaah');
        Schema::dropIfExists('kampanye');
        Schema::dropIfExists('kanal_donasi');
    }
};
