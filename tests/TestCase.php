<?php

namespace Tests;

use App\Enums\JenisKategori;
use App\Models\Kategori;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Aset Vite dibangun di image deploy, bukan di container tes.
        $this->withoutVite();
    }

    protected function kategori(string $nama, JenisKategori $jenis = JenisKategori::Pemasukan): Kategori
    {
        return Kategori::query()->firstOrCreate(
            ['nama' => $nama, 'jenis' => $jenis],
            ['aktif' => true],
        );
    }
}
