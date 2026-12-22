<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;

class AuditPolicy
{
    public function viewInstitution(User $user, Institucion $institution): bool
    {
        return (bool) $user->es_superadmin
            || ((int) $user->institucion_id === (int) $institution->id
                && $user->roles()->where('institucion_id', $institution->id)->where('name', 'promotor_director')->exists());
    }

    public function viewGlobal(User $user): bool
    {
        return (bool) $user->es_superadmin;
    }
}
