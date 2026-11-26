<?php

namespace App\Support\Qris;

use App\Models\SedekahQris;

class BsiTiruan implements GerbangQris
{
    public function buatQr(SedekahQris $sedekah): string
    {
        return PayloadQris::susun([
            '00' => '01',
            '01' => '12',
            '26' => PayloadQris::tlv('00', 'ID.CO.BSI.DEMO').PayloadQris::tlv('01', '9360000000000000000'),
            '52' => '8661',
            '53' => '360',
            '54' => (string) $sedekah->nominal,
            '58' => 'ID',
            '59' => (string) config('qris.nama_merchant_tiruan'),
            '60' => (string) config('qris.kota'),
            '62' => PayloadQris::tlv('05', (string) $sedekah->referensi),
        ]);
    }
}
