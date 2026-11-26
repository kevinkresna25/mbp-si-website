<?php

namespace App\Support\Qris;

use App\Exceptions\QrisException;
use App\Models\SedekahQris;
use App\Models\Setting;
use InvalidArgumentException;

class QrisStatisMasjid implements GerbangQris
{
    public function buatQr(SedekahQris $sedekah): string
    {
        $statis = Setting::get('qris.statis');

        if (! is_string($statis) || trim($statis) === '') {
            throw new QrisException('QRIS belum disiapkan pengurus.');
        }

        try {
            return PayloadQris::dariStatis($statis, $sedekah->nominal);
        } catch (InvalidArgumentException $e) {
            throw new QrisException('QRIS belum disiapkan pengurus.', previous: $e);
        }
    }
}
