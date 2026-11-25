<?php

namespace App\Models;

use App\Enums\JenisKegiatan;
use App\Models\Concerns\PunyaGambar;
use App\Support\JadwalKegiatan;
use Database\Factories\KegiatanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'judul',
    'slug',
    'jenis',
    'pemateri',
    'tema',
    'tempat',
    'keterangan',
    'rutin',
    'mulai',
    'sampai',
    'hari',
    'pekan',
    'jam',
    'badal',
    'gambar',
    'tautan_album',
    'tampil',
])]
class Kegiatan extends Model
{
    /** @use HasFactory<KegiatanFactory> */
    use HasFactory, PunyaGambar;

    protected $table = 'kegiatan';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rutin' => false,
        'tampil' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $kegiatan): void {
            if (blank($kegiatan->slug)) {
                $kegiatan->slug = self::buatSlugUnik((string) $kegiatan->judul);
            }
        });

        static::updated(function (self $kegiatan): void {
            if ($kegiatan->wasChanged(['rutin', 'mulai', 'sampai', 'hari', 'pekan'])) {
                JadwalKegiatan::bersihkanLiburTidakCocok($kegiatan);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisKegiatan::class,
            'rutin' => 'boolean',
            'mulai' => 'immutable_date',
            'sampai' => 'immutable_date',
            'hari' => 'array',
            'pekan' => 'array',
            'tampil' => 'boolean',
        ];
    }

    /**
     * @return HasMany<KegiatanLibur, $this>
     */
    public function libur(): HasMany
    {
        return $this->hasMany(KegiatanLibur::class, 'kegiatan_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tampil(Builder $query): void
    {
        $query->where('tampil', true);
    }

    protected function routeGambar(): string
    {
        return 'kegiatan.gambar';
    }

    private static function buatSlugUnik(string $judul): string
    {
        $dasar = Str::slug($judul);
        $dasar = $dasar !== '' ? rtrim(substr($dasar, 0, 140), '-') : 'kegiatan';
        if ($dasar === '') {
            $dasar = 'kegiatan';
        }

        $sudahAda = static::query()
            ->where('slug', $dasar)
            ->orWhere('slug', 'like', $dasar.'-%')
            ->pluck('slug')
            ->flip();

        $kandidat = $dasar;
        $urutan = 2;

        while ($sudahAda->has($kandidat)) {
            $kandidat = "{$dasar}-{$urutan}";
            $urutan++;
        }

        return $kandidat;
    }
}
