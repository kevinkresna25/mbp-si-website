<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\StatusKonfirmasi;
use App\Models\KonfirmasiDonasi;
use App\Models\User;

class KonfirmasiDonasiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Bendahara) || $user->hasRole(Role::Pimpinan);
    }

    public function view(User $user, KonfirmasiDonasi $konfirmasi): bool
    {
        return $konfirmasi->user_id === $user->id
            || $user->hasRole(Role::Bendahara)
            || $user->hasRole(Role::Pimpinan);
    }

    public function verifikasi(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function batalkan(User $user, KonfirmasiDonasi $konfirmasi): bool
    {
        return $konfirmasi->user_id === $user->id
            && $konfirmasi->status === StatusKonfirmasi::Menunggu;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, KonfirmasiDonasi $konfirmasi): bool
    {
        return false;
    }

    public function delete(User $user, KonfirmasiDonasi $konfirmasi): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
