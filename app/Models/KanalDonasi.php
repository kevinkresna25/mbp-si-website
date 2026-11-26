<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'nama',
    'dana_id',
    'rekening_id',
    'qris',
    'urutan',
    'aktif',
])]
class KanalDonasi extends Model
{
    protected $table = 'kanal_donasi';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'urutan' => 0,
        'aktif' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $kanal): void {
            if ($kanal->urutan === null || $kanal->urutan === 0) {
                $kanal->urutan = ((int) static::query()->max('urutan')) + 1;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Dana, $this>
     */
    public function dana(): BelongsTo
    {
        return $this->belongsTo(Dana::class, 'dana_id');
    }

    /**
     * @return BelongsTo<Rekening, $this>
     */
    public function rekening(): BelongsTo
    {
        return $this->belongsTo(Rekening::class, 'rekening_id');
    }

    /**
     * @return HasMany<KonfirmasiDonasi, $this>
     */
    public function konfirmasi(): HasMany
    {
        return $this->hasMany(KonfirmasiDonasi::class, 'kanal_donasi_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function isDipakai(): bool
    {
        return $this->konfirmasi()->exists();
    }
}
