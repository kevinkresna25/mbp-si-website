<?php

namespace App\Enums;

enum JenisRekening: string
{
    case Tunai = 'tunai';
    case Bank = 'bank';

    public function label(): string
    {
        return match ($this) {
            self::Tunai => 'Tunai',
            self::Bank => 'Bank',
        };
    }
}
