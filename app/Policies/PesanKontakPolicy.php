<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\PesanKontak;
use App\Models\User;

class PesanKontakPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->bisaLihat($user);
    }

    public function view(User $user, PesanKontak $pesanKontak): bool
    {
        return $this->bisaLihat($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, PesanKontak $pesanKontak): bool
    {
        return false;
    }

    public function delete(User $user, PesanKontak $pesanKontak): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function tandaiDibaca(User $user, PesanKontak $pesanKontak): bool
    {
        return $user->hasRole(Role::Sekretariat);
    }

    private function bisaLihat(User $user): bool
    {
        return $user->hasRole(Role::Sekretariat)
            || $user->hasRole(Role::Pimpinan);
    }
}
