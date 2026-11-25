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
        Schema::create('kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 120);
            $table->string('slug', 150)->unique();
            $table->string('jenis');
            $table->string('pemateri', 100)->nullable();
            $table->string('tema', 150)->nullable();
            $table->string('tempat', 120)->nullable();
            $table->text('keterangan')->nullable();
            $table->boolean('rutin')->default(false);
            $table->date('mulai');
            $table->date('sampai')->nullable();
            $table->json('hari')->nullable();
            $table->json('pekan')->nullable();
            $table->string('jam', 5)->nullable();
            $table->string('badal', 10)->nullable();
            $table->string('gambar')->nullable();
            $table->string('tautan_album', 255)->nullable();
            $table->boolean('tampil')->default(true);
            $table->timestamps();

            $table->index(['tampil', 'rutin', 'mulai']);
        });

        Schema::create('kegiatan_libur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kegiatan_id')->constrained('kegiatan')->cascadeOnDelete();
            $table->date('tanggal');
            $table->string('alasan', 150)->nullable();
            $table->timestamps();

            $table->unique(['kegiatan_id', 'tanggal']);
        });

        Schema::create('kabar', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 150);
            $table->string('slug', 180)->unique();
            $table->longText('isi');
            $table->string('gambar')->nullable();
            $table->string('tautan_album', 255)->nullable();
            $table->date('sematkan_sampai')->nullable();
            $table->boolean('tampil')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kabar');
        Schema::dropIfExists('kegiatan_libur');
        Schema::dropIfExists('kegiatan');
    }
};
