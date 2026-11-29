<?php

namespace App\Policies;

use App\Models\KlaimRelawan;
use App\Models\User;

class KlaimRelawanPolicy
{
    public function view(User $user, KlaimRelawan $klaim): bool
    {
        if ($user->bisaLihatKeuangan()) {
            return true;
        }

        return $klaim->relawan?->user_id === $user->id;
    }
}
