<?php

namespace App\Models;

use App\Exceptions\KontenException;
use App\Support\Struktur;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'parent_id',
    'nama',
    'urutan',
])]
class Unit extends Model
{
    protected $table = 'unit';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'urutan' => 0,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $unit): void {
            if ($unit->urutan === null || $unit->urutan === 0) {
                $unit->urutan = ((int) static::query()->max('urutan')) + 1;
            }
        });

        static::saving(function (self $unit): void {
            Struktur::validasiInduk($unit, $unit->parent_id);
        });

        static::deleting(function (self $unit): void {
            if ($unit->anak()->exists()) {
                throw new KontenException('Hapus atau pindahkan Unit di bawahnya dulu.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parent_id' => 'integer',
            'urutan' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function anak(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * @return HasMany<AnggotaUnit, $this>
     */
    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaUnit::class, 'unit_id')->orderBy('urutan')->orderBy('id');
    }
}
