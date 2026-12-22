<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

final class InstitucionPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    /** Configuration edit ability retained for existing configuration controllers. */
    public function manage(User $user, Institucion $institution): bool
    {
        return $this->editConfiguration($user, $institution);
    }

    public function viewConfiguration(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, [
            'institucional.configuracion.ver', 'institucional.configuracion.editar',
        ]);
    }

    public function editConfiguration(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'institucional.configuracion.editar');
    }

    public function viewSedes(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['institucional.sedes.ver', 'institucional.sedes.gestionar']);
    }

    public function manageSedes(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'institucional.sedes.gestionar');
    }

    public function viewYears(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['institucional.anios.ver', 'institucional.anios.gestionar']);
    }

    public function manageYears(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'institucional.anios.gestionar');
    }

    public function viewPersonal(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, [
            'talento_humano.personal.ver', 'talento_humano.personal.gestionar',
        ]);
    }

    public function managePersonal(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'talento_humano.personal.gestionar');
    }

    public function manageRoles(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'institucional.roles.gestionar');
    }

    public function viewStudents(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['academica.matricula.ver', 'academica.matricula.gestionar']);
    }

    public function manageStudents(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'academica.matricula.gestionar');
    }

    public function viewEnrollments(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['academica.matricula.ver', 'academica.matricula.gestionar']);
    }

    public function manageEnrollments(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'academica.matricula.gestionar');
    }

    public function viewAcademic(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, [
            'academica.estructura.ver', 'academica.estructura.gestionar',
            'academica.curriculo.ver', 'academica.curriculo.gestionar',
            'academica.secciones.gestionar',
        ]);
    }

    public function viewStructure(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['academica.estructura.ver', 'academica.estructura.gestionar']);
    }

    public function viewSections(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'academica.secciones.gestionar');
    }

    public function viewCurriculum(User $user, Institucion $institution): bool
    {
        return $this->permissions->allowsAny($user, $institution, ['academica.curriculo.ver', 'academica.curriculo.gestionar']);
    }
}
