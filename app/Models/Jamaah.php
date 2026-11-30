<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\Wilayah;
use App\Support\DeteksiWilayah;
use App\Support\Rapikan;
use Database\Factories\JamaahFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'nama',
    'no_wa',
    'jenis_kelamin',
    'alamat',
    'wilayah',
    'wilayah_manual',
    'email',
    'catatan',
])]
class Jamaah extends Model
{
    /** @use HasFactory<JamaahFactory> */
    use HasFactory;

    protected $table = 'jamaah';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'wilayah_manual' => false,
    ];

    protected static function booted(): void
    {
        static::saving(function (self $jamaah): void {
            if ((! $jamaah->exists || $jamaah->isDirty('alamat')) && ! $jamaah->isDirty('wilayah')) {
                $jamaah->wilayah = DeteksiWilayah::dari($jamaah->alamat);
                $jamaah->wilayah_manual = false;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'wilayah' => Wilayah::class,
            'wilayah_manual' => 'boolean',
        ];
    }

    protected function nama(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null
                ? Rapikan::nama($value)
                : null,
        );
    }

    protected function alamat(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null
                ? Rapikan::alamat($value)
                : null,
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null && trim($value) !== ''
                ? Str::lower(trim($value))
                : null,
        );
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Catatan yang punya catatan lain dengan nomor WA atau nama sama.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function mungkinSama(Builder $query): void
    {
        $tabel = $this->getTable();

        $query->whereExists(function (QueryBuilder $sub) use ($tabel): void {
            $sub->selectRaw('1')
                ->from("{$tabel} as j2")
                ->whereColumn('j2.id', '!=', "{$tabel}.id")
                ->where(function (QueryBuilder $cocok) use ($tabel): void {
                    $cocok->where(function (QueryBuilder $wa) use ($tabel): void {
                        $wa->whereNotNull("{$tabel}.no_wa")
                            ->whereNotNull('j2.no_wa')
                            ->whereColumn('j2.no_wa', "{$tabel}.no_wa");
                    })->orWhereRaw("LOWER(TRIM(j2.nama)) = LOWER(TRIM({$tabel}.nama))");
                });
        });
    }

    public function dataDiriLengkap(): bool
    {
        return filled($this->nama)
            && filled($this->no_wa)
            && filled($this->jenis_kelamin)
            && filled($this->alamat);
    }
}
