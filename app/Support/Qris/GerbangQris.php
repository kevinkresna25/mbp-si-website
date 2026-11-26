<?php

namespace App\Support\Qris;

use App\Models\SedekahQris;

interface GerbangQris
{
    /**
     * Membuat isi QRIS untuk transaksi sedekah yang diberikan.
     */
    public function buatQr(SedekahQris $sedekah): string;
}
