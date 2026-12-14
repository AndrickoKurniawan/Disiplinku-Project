<?php

namespace App\Policies;

use App\Models\Pengampu;
use App\Models\User;

class PengampuPolicy
{
    /**
     * Tentukan apakah pengguna berhak mengakses kelas & mapel yang diampu.
     */
    public function manage(User $user, Pengampu $pengampu): bool
    {
        if (! $user->hasRole('guru_mapel')) {
            return false;
        }

        if ($user->guru_id === null) {
            return false;
        }

        return (int) $pengampu->guru_id === (int) $user->guru_id;
    }
}
