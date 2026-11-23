<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Transaksi;
use App\Models\User;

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
        return $user->hasRole(Role::Bendahara);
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
