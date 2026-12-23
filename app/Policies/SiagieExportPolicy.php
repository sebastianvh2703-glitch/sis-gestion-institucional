<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

final class SiagieExportPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function nomina(User $user, Institucion $institution): bool
    {
        return $this->canExport($user, $institution, 'academica.matricula.ver');
    }

    public function acta(User $user, Institucion $institution): bool
    {
        return $this->canExport($user, $institution, 'academica.evaluacion.ver');
    }

    private function canExport(User $user, Institucion $institution, string $permission): bool
    {
        return $this->permissions->hasAnyRole($user, $institution, [
            'promotor_director',
            'coordinador_academico',
        ]) && $this->permissions->allows($user, $institution, $permission);
    }
}
