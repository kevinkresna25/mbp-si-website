<?php

namespace App\Enums;

enum StatusSedekahQris: string
{
    case Menunggu = 'menunggu';
    case Lunas = 'lunas';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Menunggu => 'Menunggu pembayaran',
            self::Lunas => 'Lunas',
            self::Dibatalkan => 'Dibatalkan',
        };
    }
}
