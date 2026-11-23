<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tahun', 'bulan', 'ditutup_oleh'])]
class TutupBuku extends Model
{
    protected $table = 'tutup_buku';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun' => 'integer',
            'bulan' => 'integer',
        ];
    }
}
