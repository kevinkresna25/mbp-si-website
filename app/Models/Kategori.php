<?php

namespace App\Models;

use App\Enums\JenisKategori;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'jenis', 'aktif'])]
class Kategori extends Model
{
    protected $table = 'kategori';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'aktif' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisKategori::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'kategori_id');
    }

    public function isDipakai(): bool
    {
        return $this->transaksi()->exists();
    }
}
