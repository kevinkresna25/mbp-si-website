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
        Schema::create('unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('unit')->restrictOnDelete();
            $table->string('nama', 120);
            $table->smallInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('anggota_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained('unit')->cascadeOnDelete();
            $table->string('nama', 100)->nullable();
            $table->string('jabatan', 100);
            $table->smallInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('anggota_unit');
        Schema::dropIfExists('unit');
    }
};
