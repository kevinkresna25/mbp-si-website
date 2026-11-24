<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use Database\Factories\JamaahFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    public function alamatLengkap(): string
    {
        if ($this->di_bukit_palma) {
            return trim('Perumahan Bukit Palma '.($this->blok ?? ''));
        }

        return (string) ($this->alamat ?? '');
    }
}
