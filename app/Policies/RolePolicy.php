<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Role;
use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

class RolePolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function manage(User $user, Role $role): bool
    {
        if ($user->es_superadmin) {
            return $role->institucion_id !== null;
        }

        return $role->institucion_id !== null
            && $this->permissions->allows($user, Institucion::query()->findOrFail((int) $role->institucion_id), 'institucional.roles.gestionar');
    }

    public function update(User $user, Role $role): bool
    {
        return $role->name !== 'superadmin_saas' && $this->manage($user, $role);
    }
}
