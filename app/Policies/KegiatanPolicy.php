<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Kegiatan;
use App\Models\User;

class KegiatanPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->bisaLihat($user);
    }

    public function view(User $user, Kegiatan $kegiatan): bool
    {
        return $this->bisaLihat($user);
    }

    public function create(User $user): bool
    {
        return $this->bisaTulis($user);
    }

    public function update(User $user, Kegiatan $kegiatan): bool
    {
        return $this->bisaTulis($user);
    }

    public function delete(User $user, Kegiatan $kegiatan): bool
    {
        return $this->bisaTulis($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    private function bisaLihat(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat)
            || $user->hasRole(Role::Publikasi)
            || $user->hasRole(Role::Pimpinan);
    }

    private function bisaTulis(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat)
            || $user->hasRole(Role::Publikasi);
    }
}
