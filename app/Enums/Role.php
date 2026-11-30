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

    public function description(): string
    {
        return match ($this) {
            self::Admin => 'Mengatur Peran pengguna dan koreksi Jadwal Sholat.',
            self::Pimpinan => 'Melihat Keuangan, Donasi, Kegiatan, Kabar, Struktur, Pesan Kontak, dan Jamaah tanpa mengubah.',
            self::Bendahara => 'Mengurus Keuangan dan Donasi: Transaksi, Dana, Rekening, Kategori, Kanal Donasi, Kampanye, Konfirmasi Donasi, Tutup Buku.',
            self::StafKeuangan => 'Mencatat Transaksi dan Transfer, serta mengoreksi atau membatalkan catatannya sendiri.',
            self::PanitiaZakat => 'Belum dipakai: modul Zakat belum ada.',
            self::Sekretariat => 'Mengurus Kegiatan, Kabar, Profil Masjid, Struktur, Pesan Kontak, dan pendaftaran Relawan.',
            self::Publikasi => 'Menulis Kabar dan Kegiatan.',
            self::DataJamaah => 'Mengurus data Jamaah dan impor.',
            self::Inventaris => 'Belum dipakai: modul Inventaris belum ada.',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return self::mapCases(fn (self $role): string => $role->label());
    }

    /**
     * @return array<string, string>
     */
    public static function descriptions(): array
    {
        return self::mapCases(fn (self $role): string => $role->description());
    }

    /**
     * @param  callable(self): string  $nilai
     * @return array<string, string>
     */
    private static function mapCases(callable $nilai): array
    {
        $hasil = [];
        foreach (self::cases() as $role) {
            $hasil[$role->value] = $nilai($role);
        }

        return $hasil;
    }
}
