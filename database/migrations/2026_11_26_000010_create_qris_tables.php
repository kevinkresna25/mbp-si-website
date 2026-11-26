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
        Schema::create('sedekah_qris', function (Blueprint $table): void {
            $table->id();
            $table->string('referensi', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('dana_id')->constrained('dana')->restrictOnDelete();
            $table->unsignedBigInteger('nominal');
            $table->text('qr_content');
            $table->string('status')->index();
            $table->boolean('sembunyikan_nama')->default(false);
            $table->dateTime('kedaluwarsa_at');
            $table->dateTime('lunas_at')->nullable();
            $table->string('sumber_lunas', 20)->nullable();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('rekap_qris', function (Blueprint $table): void {
            $table->id();
            $table->date('mulai')->unique();
            $table->date('sampai');
            $table->unsignedBigInteger('total_aplikasi');
            $table->unsignedBigInteger('total_web');
            $table->unsignedBigInteger('sisa');
            $table->foreignId('dana_id')->constrained('dana')->restrictOnDelete();
            $table->foreignId('transaksi_id')->nullable()->unique()->constrained('transaksi')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('sembunyikan_nama')->default(false)->after('roles');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('sembunyikan_nama');
        });

        Schema::dropIfExists('rekap_qris');
        Schema::dropIfExists('sedekah_qris');
    }
};
