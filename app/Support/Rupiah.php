<?php

namespace App\Support;

class Rupiah
{
    public static function format(int $nominal): string
    {
        $prefix = $nominal < 0 ? '-Rp' : 'Rp';

        return $prefix.number_format(abs($nominal), 0, ',', '.');
    }
}
