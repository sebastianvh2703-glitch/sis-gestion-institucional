<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

final class TreasuryPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function view(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'administrativa.tesoreria.ver');
    }

    public function manage(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'administrativa.tesoreria.gestionar');
    }
}
