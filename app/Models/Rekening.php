<?php

namespace App\Models;

use App\Enums\JenisRekening;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'jenis', 'bank', 'nomor', 'atas_nama', 'aktif'])]
class Rekening extends Model
{
    protected $table = 'rekening';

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
            'jenis' => JenisRekening::class,
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'rekening_id');
    }

    public function isDipakai(): bool
    {
        return $this->transaksi()->exists();
    }
}
