<?php

namespace App\Enums;

enum JalurSumbangan: string
{
    case QrisWeb = 'qris_web';
    case Transfer = 'transfer';
    case QrisPoster = 'qris_poster';
    case Klaim = 'klaim';

    public function label(): string
    {
        return match ($this) {
            self::QrisWeb => 'QRIS website',
            self::Transfer => 'Transfer bank',
            self::QrisPoster => 'QRIS poster/kotak',
            self::Klaim => 'Klaim bukti transfer',
        };
    }
}
