<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Pimpinan = 'pimpinan';
    case Bendahara = 'bendahara';
    case StafKeuangan = 'staf_keuangan';
    case PanitiaZakat = 'panitia_zakat';
    case Sekretariat = 'sekretariat';
    case Publikasi = 'publikasi';
    case DataJamaah = 'data_jamaah';
    case Inventaris = 'inventaris';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Pimpinan => 'Pimpinan',
            self::Bendahara => 'Bendahara',
            self::StafKeuangan => 'Staf Keuangan',
            self::PanitiaZakat => 'Panitia Zakat',
            self::Sekretariat => 'Sekretariat',
            self::Publikasi => 'Publikasi',
            self::DataJamaah => 'Data Jamaah',
            self::Inventaris => 'Inventaris',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $role) {
            $options[$role->value] = $role->label();
        }

        return $options;
    }
}
