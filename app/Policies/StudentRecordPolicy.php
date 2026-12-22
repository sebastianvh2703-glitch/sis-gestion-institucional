<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Apoderado;
use App\Models\Estudiante;
use App\Models\EstudianteApoderado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MovimientoMatricula;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;
use Illuminate\Database\Eloquent\Model;

final class StudentRecordPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function view(User $user, Model $record): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        $record->loadMissing(match (true) {
            $record instanceof Estudiante => [],
            $record instanceof Matricula => ['estudiante', 'anioEscolar', 'seccion.anioEscolar'],
            default => [],
        });
        $institutionIds = match (true) {
            $record instanceof Estudiante, $record instanceof Apoderado => [$record->institucion_id],
            $record instanceof Matricula => [
                $record->estudiante?->institucion_id,
                $record->anioEscolar?->institucion_id,
                $record->seccion?->anioEscolar?->institucion_id,
            ],
            default => [],
        };

        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        return $this->permissions->allowsAny(
            $user,
            Institucion::query()->findOrFail((int) $institutionIds[0]),
            ['academica.matricula.ver', 'academica.matricula.gestionar'],
        );
    }

    public function manage(User $user, Model $record): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        $record->loadMissing(match (true) {
            $record instanceof Estudiante, $record instanceof Apoderado => [],
            $record instanceof EstudianteApoderado => ['estudiante', 'apoderado'],
            $record instanceof Matricula => ['estudiante', 'anioEscolar', 'seccion.anioEscolar'],
            $record instanceof MovimientoMatricula => [
                'matricula.estudiante', 'matricula.anioEscolar',
                'seccionOrigen.anioEscolar', 'seccionDestino.anioEscolar',
            ],
            default => [],
        });

        $institutionIds = match (true) {
            $record instanceof Estudiante, $record instanceof Apoderado => [$record->institucion_id],
            $record instanceof EstudianteApoderado => [
                $record->estudiante?->institucion_id,
                $record->apoderado?->institucion_id,
            ],
            $record instanceof Matricula => [
                $record->estudiante?->institucion_id,
                $record->anioEscolar?->institucion_id,
                $record->seccion?->anioEscolar?->institucion_id,
            ],
            $record instanceof MovimientoMatricula => [
                $record->matricula?->estudiante?->institucion_id,
                $record->matricula?->anioEscolar?->institucion_id,
                $record->seccionOrigen?->anioEscolar?->institucion_id,
                ...($record->seccion_destino_id !== null ? [$record->seccionDestino?->anioEscolar?->institucion_id] : []),
            ],
            default => [],
        };

        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        if ($record instanceof Matricula
            && ((int) ($record->seccion?->anio_escolar_id ?? 0) === 0
                || (int) $record->seccion->anio_escolar_id !== (int) $record->anio_escolar_id)) {
            return false;
        }

        if ($record instanceof MovimientoMatricula) {
            $yearId = (int) ($record->matricula?->anio_escolar_id ?? 0);
            if ($yearId === 0 || $record->seccionOrigen === null
                || (int) $record->seccionOrigen->anio_escolar_id !== $yearId) {
                return false;
            }
            if ($record->seccion_destino_id !== null
                && ($record->seccionDestino === null || (int) $record->seccionDestino->anio_escolar_id !== $yearId)) {
                return false;
            }
        }

        return $this->permissions->allows(
            $user,
            Institucion::query()->findOrFail((int) $institutionIds[0]),
            'academica.matricula.gestionar',
        );
    }

    /** @param list<?int> $institutionIds */
    private function belongsToUserInstitution(User $user, array $institutionIds): bool
    {
        if ($institutionIds === [] || in_array(null, $institutionIds, true)) {
            return false;
        }

        $ids = array_map(static fn (mixed $id): int => (int) $id, $institutionIds);
        return ! in_array(0, $ids, true)
            && count(array_unique($ids)) === 1
            && (int) $user->institucion_id === $ids[0];
    }
}
