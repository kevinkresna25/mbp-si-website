<?php

namespace App\Models;

use App\Enums\JenisKelamin;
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
    'di_bukit_palma',
    'blok',
    'alamat',
    'email',
    'catatan',
])]
class Jamaah extends Model
{
    /** @use HasFactory<JamaahFactory> */
    use HasFactory;

    protected $table = 'jamaah';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'di_bukit_palma' => 'boolean',
        ];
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

    public function alamatLengkap(): string
    {
        if ($this->di_bukit_palma) {
            return trim('Perumahan Bukit Palma '.($this->blok ?? ''));
        }

        return (string) ($this->alamat ?? '');
    }
}
