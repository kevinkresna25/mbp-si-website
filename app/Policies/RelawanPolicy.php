<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Relawan;
use App\Models\User;
use App\Support\Relawan\RelawanLayanan;

class RelawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan() || $user->hasRole(Role::Sekretariat);
    }

    public function view(User $user, Relawan $relawan): bool
    {
        return $user->bisaLihatKeuangan() || $user->hasRole(Role::Sekretariat);
    }

    public function daftar(User $user): bool
    {
        return RelawanLayanan::adalahPengelola($user);
    }

    public function ubahDraf(User $user, Relawan $relawan): bool
    {
        return RelawanLayanan::adalahPengelola($user) && $relawan->isDraf();
    }

    public function hapusDraf(User $user, Relawan $relawan): bool
    {
        return RelawanLayanan::adalahPengelola($user) && $relawan->isDraf();
    }

    public function verifikasi(User $user, ?Relawan $relawan = null): bool
    {
        return RelawanLayanan::adalahPengelola($user) && ($relawan === null || $relawan->isDraf());
    }

    public function aturAktif(User $user, Relawan $relawan): bool
    {
        return RelawanLayanan::adalahPengelola($user) && ! $relawan->isDraf();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Relawan $relawan): bool
    {
        return false;
    }

    public function delete(User $user, Relawan $relawan): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
