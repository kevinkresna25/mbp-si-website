<?php

namespace App\Policies;

use App\Enums\JenisTransaksi;
use App\Enums\Role;
use App\Models\Transaksi;
use App\Models\TutupBuku;
use App\Models\User;
use App\Support\Keuangan;

class TransaksiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Transaksi $transaksi): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function catat(User $user): bool
    {
        return $user->bisaInputKeuangan();
    }

    public function transfer(User $user): bool
    {
        return $user->bisaInputKeuangan();
    }

    public function saldoAwal(User $user): bool
    {
        return $user->hasRole(Role::Bendahara)
            && TutupBuku::query()->doesntExist();
    }

    public function pindahDana(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function penyesuaian(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function tutupBuku(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function batalkan(User $user, Transaksi $transaksi): bool
    {
        if ($transaksi->isDibatalkan()) {
            return false;
        }

        if (app(Keuangan::class)->bulanSudahDitutup($transaksi->tanggal)) {
            return false;
        }

        if ($user->hasRole(Role::Bendahara)) {
            return true;
        }

        if (in_array($transaksi->jenis, [JenisTransaksi::SaldoAwal, JenisTransaksi::PindahDana], true)) {
            return false;
        }

        return $user->hasRole(Role::StafKeuangan) && $transaksi->dibuat_oleh === $user->id;
    }

    public function koreksi(User $user, Transaksi $transaksi): bool
    {
        return $transaksi->jenis === JenisTransaksi::Biasa
            && $this->batalkan($user, $transaksi);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Transaksi $transaksi): bool
    {
        return false;
    }

    public function delete(User $user, Transaksi $transaksi): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
