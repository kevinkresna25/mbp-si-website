<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama', 'kode', 'aktif'])]
class Dana extends Model
{
    protected $table = 'dana';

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
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Transaksi, $this>
     */
    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'dana_id');
    }

    public function isBawaan(): bool
    {
        return $this->kode !== null;
    }

    public function isZakat(): bool
    {
        return in_array($this->kode, ['zakat_fitrah', 'zakat_mal'], true);
    }

    public function isDipakai(): bool
    {
        return $this->transaksi()->exists();
    }
}
