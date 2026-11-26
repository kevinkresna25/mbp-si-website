<?php

return [
    // tiruan | statis (QR dari QRIS statis masjid) | bsi kelak
    'gerbang' => env('QRIS_GERBANG', 'tiruan'),
    'simulasi' => (bool) env('QRIS_SIMULASI', false),
    'nominal_min' => 1000,
    'nominal_max' => 10_000_000,
    'masa_berlaku_menit' => 15,
    'batas_menunggu' => 3,
    'nama_merchant_tiruan' => 'DEMO MASJID BUKIT PALMA',
    'kota' => 'SURABAYA',
];
