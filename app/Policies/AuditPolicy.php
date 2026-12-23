<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

class AuditPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function viewInstitution(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'institucional.auditoria.ver');
    }

    public function viewGlobal(User $user): bool
    {
        return (bool) $user->es_superadmin;
    }
}
