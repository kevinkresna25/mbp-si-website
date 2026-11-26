<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Rekening;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class RekeningPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Rekening $rekening): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Rekening $rekening): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Rekening $rekening): bool|Response
    {
        if (! $user->hasRole(Role::Bendahara)) {
            return false;
        }

        if ($rekening->isDipakai()) {
            return Response::deny('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.');
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
