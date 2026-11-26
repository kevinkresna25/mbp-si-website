<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class KategoriPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function view(User $user, Kategori $kategori): bool
    {
        return $user->bisaLihatKeuangan();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function update(User $user, Kategori $kategori): bool
    {
        return $user->hasRole(Role::Bendahara);
    }

    public function delete(User $user, Kategori $kategori): bool|Response
    {
        if (! $user->hasRole(Role::Bendahara)) {
            return false;
        }

        if ($kategori->isDipakai()) {
            return Response::deny('Sudah dipakai di Transaksi. Nonaktifkan lewat Ubah.');
        }

        return true;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
