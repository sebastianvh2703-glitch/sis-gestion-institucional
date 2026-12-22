<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\PersonalInstitucional;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

class PersonalInstitucionalPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function manage(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'talento_humano.personal.gestionar');
    }

    public function access(User $user, PersonalInstitucional $personal): bool
    {
        $personal->loadMissing('sede');
        $institutionId = $personal->sede?->institucion_id;
        if ($institutionId === null) {
            return false;
        }

        return $this->permissions->allowsAny($user, Institucion::query()->findOrFail((int) $institutionId), [
            'talento_humano.personal.ver', 'talento_humano.personal.gestionar',
        ]);
    }
}
