<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Dana;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DanaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Dana $dana): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Dana $dana): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Dana $dana): bool|Response
    {
        if (! $user->hasRole(Role::Bendahara)) {
            return false;
        }

        if ($dana->isBawaan()) {
            return Response::deny('Dana bawaan tidak bisa dihapus.');
        }

        if ($dana->isDipakai()) {
            return Response::deny('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.');
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
