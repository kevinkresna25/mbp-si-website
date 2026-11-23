<?php

namespace App\Enums;

enum JenisTransaksi: string
{
    case Biasa = 'biasa';
    case SaldoAwal = 'saldo_awal';
    case Transfer = 'transfer';
    case PindahDana = 'pindah_dana';
    case Penyesuaian = 'penyesuaian';

    public function label(): string
    {
        return match ($this) {
            self::Biasa => 'Transaksi',
            self::SaldoAwal => 'Saldo Awal',
            self::Transfer => 'Transfer',
            self::PindahDana => 'Pindah Dana',
            self::Penyesuaian => 'Penyesuaian',
        };
    }
}
