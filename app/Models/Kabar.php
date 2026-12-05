<?php

namespace App\Models;

use App\Models\Concerns\PunyaGambar;
use App\Support\HtmlBersih;
use Database\Factories\KabarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

#[Fillable([
    'judul',
    'slug',
    'isi',
    'gambar',
    'tautan_album',
    'sematkan_sampai',
    'tampil',
])]
class Kabar extends Model
{
    /** @use HasFactory<KabarFactory> */
    use HasFactory, PunyaGambar;

    protected $table = 'kabar';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tampil' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $kabar): void {
            if (blank($kabar->slug)) {
                $kabar->slug = self::buatSlugUnik((string) $kabar->judul);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sematkan_sampai' => 'immutable_date',
            'tampil' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tampil(Builder $query): void
    {
        $query->where('tampil', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function urutanSematan(Builder $query): void
    {
        $hariIni = now('Asia/Jakarta')->toDateString();

        $query
            ->orderByRaw('CASE WHEN sematkan_sampai IS NOT NULL AND sematkan_sampai >= ? THEN 0 ELSE 1 END', [$hariIni])
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Mengambil Kabar tampil untuk beranda: yang disematkan (sematkan_sampai >= hari ini) dulu, lalu terbaru.
     *
     * @return Collection<int, self>
     */
    public static function untukBeranda(int $maks = 3): Collection
    {
        if ($maks <= 0) {
            return collect();
        }

        return static::query()
            ->tampil()
            ->urutanSematan()
            ->limit($maks)
            ->get();
    }

    public function teksPolos(): string
    {
        $bersih = HtmlBersih::dari($this->isi);
        if ($bersih === '') {
            return '';
        }

        $denganSpasi = preg_replace('#</(?:p|h2|h3|li|blockquote)>|<br\b[^>]*>#i', ' ', $bersih) ?? $bersih;
        $teks = html_entity_decode(strip_tags($denganSpasi), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\p{Z}\s]+/u', ' ', $teks) ?? '');
    }

    public function kalimatPertama(int $maks = 200): string
    {
        if ($maks <= 0) {
            return '';
        }

        $teks = $this->teksPolos();
        if ($teks === '') {
            return '';
        }

        // shortcut: kalimat dipotong di tanda baca + spasi pertama, singkatan seperti "Dr." memotong lebih awal; ganti ringkasan tersimpan bila pengurus mengeluh
        $potongan = preg_split('/(?<=[.!?])\s+/u', $teks, 2);
        $kalimat = is_array($potongan) ? $potongan[0] : $teks;

        if (mb_strlen($kalimat) <= $maks) {
            return $kalimat;
        }

        return rtrim(mb_substr($kalimat, 0, $maks - 1)).'…';
    }

    protected function routeGambar(): string
    {
        return 'kabar.gambar';
    }

    private static function buatSlugUnik(string $judul): string
    {
        $dasar = Str::slug($judul);
        $dasar = $dasar !== '' ? rtrim(substr($dasar, 0, 170), '-') : 'kabar';
        if ($dasar === '') {
            $dasar = 'kabar';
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
