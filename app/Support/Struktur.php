<?php

namespace App\Support;

use App\Enums\Role;
use App\Exceptions\KontenException;
use App\Models\AnggotaUnit;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

class Struktur
{
    private const string KUNCI_PERIODE = 'struktur.periode';

    private const int MAKS_PANJANG_PERIODE = 40;

    /**
     * Menyusun pohon Struktur Organisasi dalam dua query, tanpa kursi atau Unit kosong.
     *
     * @return list<array{
     *     id: int,
     *     nama: string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     turunan: list<mixed>,
     * }>
     */
    public static function pohon(): array
    {
        $units = Unit::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $anggotaRows = AnggotaUnit::query()
            ->whereNotNull('nama')
            ->where('nama', '!=', '')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $anggotaPerUnit = [];
        foreach ($anggotaRows as $row) {
            $nama = trim((string) $row->nama);
            $jabatan = trim((string) $row->jabatan);
            if ($nama === '' || $jabatan === '') {
                continue;
            }

            $anggotaPerUnit[(int) $row->unit_id][] = [
                'id' => (int) $row->id,
                'jabatan' => $jabatan,
                'nama' => $nama,
            ];
        }

        $unitPerInduk = [];
        foreach ($units as $unit) {
            $indukKey = $unit->parent_id !== null ? (int) $unit->parent_id : 0;
            $unitPerInduk[$indukKey][] = $unit;
        }

        return self::bangunCabang(0, $unitPerInduk, $anggotaPerUnit);
    }

    public static function periode(): ?string
    {
        $nilai = Setting::get(self::KUNCI_PERIODE);
        if (! is_string($nilai)) {
            return null;
        }

        $bersih = trim($nilai);

        return $bersih !== '' ? $bersih : null;
    }

    public static function simpanPeriode(?string $periode, User $oleh): void
    {
        if (! $oleh->hasRole(Role::Sekretariat)) {
            throw new AuthorizationException('Hanya Sekretariat yang dapat mengubah periode struktur organisasi.');
        }

        $bersih = is_string($periode) ? trim($periode) : '';

        if ($bersih !== '' && mb_strlen($bersih) > self::MAKS_PANJANG_PERIODE) {
            throw new KontenException('Periode paling banyak 40 karakter.');
        }

        Setting::put(self::KUNCI_PERIODE, $bersih !== '' ? $bersih : null);
    }

    /**
     * Memastikan Unit induk bukan dirinya sendiri maupun salah satu turunannya.
     */
    public static function validasiInduk(?Unit $unit, ?int $parentId): void
    {
        if ($parentId === null || $unit === null || $unit->getKey() === null) {
            return;
        }

        $unitId = (int) $unit->getKey();
        if ($parentId === $unitId) {
            throw new KontenException('Unit induk tidak boleh dirinya sendiri atau Unit di bawahnya.');
        }

        $indukPerUnit = Unit::query()->pluck('parent_id', 'id')->all();
        $saatIni = $parentId;
        $dikunjungi = [];

        while ($saatIni > 0 && ! isset($dikunjungi[$saatIni])) {
            if ($saatIni === $unitId) {
                throw new KontenException('Unit induk tidak boleh dirinya sendiri atau Unit di bawahnya.');
            }

            $dikunjungi[$saatIni] = true;
            $induk = $indukPerUnit[$saatIni] ?? null;
            $saatIni = is_numeric($induk) ? (int) $induk : 0;
        }
    }

    /**
     * @param  array<int, list<Unit>>  $unitPerInduk
     * @param  array<int, list<array{id: int, jabatan: string, nama: string}>>  $anggotaPerUnit
     * @param  array<int, bool>  $dikunjungi
     * @return list<array{
     *     id: int,
     *     nama: string,
     *     anggota: list<array{id: int, jabatan: string, nama: string}>,
     *     turunan: list<mixed>,
     * }>
     */
    private static function bangunCabang(
        int $indukId,
        array $unitPerInduk,
        array $anggotaPerUnit,
        array $dikunjungi = [],
    ): array {
        $cabang = [];

        foreach ($unitPerInduk[$indukId] ?? [] as $unit) {
            $unitId = (int) $unit->id;
            if (isset($dikunjungi[$unitId])) {
                continue;
            }

            $turunan = self::bangunCabang(
                $unitId,
                $unitPerInduk,
                $anggotaPerUnit,
                $dikunjungi + [$unitId => true],
            );
            $anggota = $anggotaPerUnit[$unitId] ?? [];

            if ($anggota === [] && $turunan === []) {
                continue;
            }

            $cabang[] = [
                'id' => $unitId,
                'nama' => $unit->nama,
                'anggota' => $anggota,
                'turunan' => $turunan,
            ];
        }

        return $cabang;
    }
}
