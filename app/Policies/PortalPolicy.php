<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Apoderado;
use App\Models\ComprobanteElectronico;
use App\Models\Estudiante;
use App\Models\Institucion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;

final class PortalPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function roleFor(User $user, Institucion $institution): ?string
    {
        if ($user->es_superadmin || (int) $user->institucion_id !== (int) $institution->id) {
            return null;
        }

        $roles = $user->relationLoaded('roles') ? $user->roles : $user->load('roles')->roles;
        foreach (['padre_apoderado', 'estudiante'] as $role) {
            if ($roles->contains(static fn ($assignedRole): bool =>
                (int) $assignedRole->institucion_id === (int) $institution->id
                && $assignedRole->name === $role)) {
                return $role;
            }
        }

        return null;
    }

    public function access(User $user, Institucion $institution): bool
    {
        $role = $this->roleFor($user, $institution);
        if ($role === null) {
            return false;
        }

        return $this->permissions->allowsAny($user, $institution, $role === 'padre_apoderado'
            ? ['portal.notas.ver', 'portal.asistencia.ver', 'portal.estado_cuenta.ver']
            : ['portal.notas.ver', 'portal.asistencia.ver']);
    }

    public function viewAcademicRecord(User $user, Estudiante $student, Institucion $institution): bool
    {
        if ((int) $student->institucion_id !== (int) $institution->id
            || (int) $user->institucion_id !== (int) $institution->id) {
            return false;
        }
        if (! $this->permissions->allows($user, $institution, 'portal.notas.ver')) {
            return false;
        }

        return match ($this->roleFor($user, $institution)) {
            'estudiante' => (int) $student->user_id === (int) $user->id,
            'padre_apoderado' => $this->linkedToGuardian($user, $student, $institution),
            default => false,
        };
    }

    public function viewFamilyAccount(User $user, Estudiante $student, Institucion $institution): bool
    {
        return $this->roleFor($user, $institution) === 'padre_apoderado'
            && $this->permissions->allows($user, $institution, 'portal.estado_cuenta.ver')
            && $this->viewAcademicRecord($user, $student, $institution);
    }

    public function viewAttendance(User $user, Estudiante $student, Institucion $institution): bool
    {
        return $this->roleFor($user, $institution) !== null
            && $this->permissions->allows($user, $institution, 'portal.asistencia.ver')
            && $this->viewAcademicRecord($user, $student, $institution);
    }

    public function viewReceipt(User $user, ComprobanteElectronico $receipt, Institucion $institution): bool
    {
        if ($this->roleFor($user, $institution) !== 'padre_apoderado') {
            return false;
        }
        if (! $this->permissions->allows($user, $institution, 'portal.estado_cuenta.ver')) {
            return false;
        }

        $receipt->loadMissing([
            'pago.sede',
            'pago.detalles.cuenta.matricula.estudiante.apoderados',
        ]);

        $payment = $receipt->pago;

        if ($payment === null
            || (int) $payment->sede?->institucion_id !== (int) $institution->id
            || $payment->detalles->isEmpty()) {
            return false;
        }

        foreach ($payment->detalles as $detail) {
            $student = $detail->cuenta?->matricula?->estudiante;
            if (! $student instanceof Estudiante
                || (int) $student->institucion_id !== (int) $institution->id
                || ! $this->linkedToGuardian($user, $student, $institution)) {
                return false;
            }
        }

        return true;
    }

    private function linkedToGuardian(User $user, Estudiante $student, Institucion $institution): bool
    {
        if ($student->relationLoaded('apoderados')) {
            return $student->apoderados->contains(static fn (Apoderado $guardian): bool =>
                (int) $guardian->institucion_id === (int) $institution->id
                && (int) $guardian->user_id === (int) $user->id);
        }

        return $student->apoderados()
            ->where('apoderados.institucion_id', $institution->id)
            ->where('apoderados.user_id', $user->id)
            ->exists();
    }
}
