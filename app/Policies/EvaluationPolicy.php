<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AsignacionDocente;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionDetalle;
use App\Models\CalificacionFinalArea;
use App\Models\CriterioEvaluacion;
use App\Models\EscalaCalificacion;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;
use Illuminate\Database\Eloquent\Model;

final class EvaluationPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function viewInstitution(User $user, Institucion $institution): bool
    {
        return $this->permissions->allows($user, $institution, 'academica.evaluacion.ver');
    }

    public function viewRecord(User $user, Model $record): bool
    {
        if ($user->es_superadmin) return true;
        if (! $record instanceof AsignacionDocente) return false;
        $record->loadMissing(['seccion.anioEscolar', 'seccion.grado.nivel.sede', 'malla.anioEscolar', 'malla.area.nivel.sede']);
        $institutionIds = [
            $record->seccion?->anioEscolar?->institucion_id,
            $record->seccion?->grado?->nivel?->sede?->institucion_id,
            $record->malla?->anioEscolar?->institucion_id,
            $record->malla?->area?->nivel?->sede?->institucion_id,
        ];
        if (! $this->belongsToUserInstitution($user, $institutionIds)) return false;
        $institution = Institucion::query()->find((int) $institutionIds[0]);

        return $institution !== null && $this->permissions->allowsAny($user, $institution, [
            'academica.curriculo.ver', 'academica.curriculo.gestionar',
        ]);
    }

    public function view(User $user, Model $record): bool
    {
        return $this->viewRecord($user, $record);
    }

    public function manageCriteria(User $user, Institucion $institution): bool
    {
        return $this->isAcademicManager($user, $institution, ['academica.evaluacion.criterios.gestionar']);
    }

    public function manage(User $user, Model $record): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        $record->loadMissing(match (true) {
            $record instanceof EscalaCalificacion => ['institucion'],
            $record instanceof CriterioEvaluacion => [
                'malla.anioEscolar', 'malla.grado.nivel.sede', 'malla.area.nivel.sede',
                'competencia.area.nivel.sede', 'periodo.anioEscolar',
            ],
            $record instanceof CalificacionDetalle => [
                'matricula.estudiante', 'matricula.anioEscolar', 'matricula.seccion.grado.nivel.sede',
                'criterio.malla.anioEscolar', 'criterio.malla.grado.nivel.sede',
                'criterio.malla.area.nivel.sede', 'criterio.periodo.anioEscolar',
            ],
            $record instanceof CalificacionCompetenciaPeriodo => [
                'matricula.estudiante', 'matricula.anioEscolar', 'competencia.area.nivel.sede', 'periodo.anioEscolar',
            ],
            $record instanceof CalificacionFinalArea => [
                'matricula.estudiante', 'matricula.anioEscolar', 'malla.anioEscolar',
                'malla.grado.nivel.sede', 'malla.area.nivel.sede',
            ],
            $record instanceof Asistencia => [
                'matricula.estudiante', 'matricula.anioEscolar', 'matricula.seccion.grado.nivel.sede',
                'asignacion.seccion.grado.nivel.sede', 'asignacion.malla.area.nivel.sede',
            ],
            $record instanceof AsignacionDocente => [
                'seccion.anioEscolar', 'seccion.grado.nivel.sede', 'malla.anioEscolar',
                'malla.grado.nivel.sede', 'malla.area.nivel.sede', 'docente.sede',
            ],
            $record instanceof Matricula => ['estudiante', 'anioEscolar', 'seccion.anioEscolar', 'seccion.grado.nivel.sede'],
            default => [],
        });

        $institutionIds = $this->institutionIds($record);
        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        $permission = match (true) {
            $record instanceof EscalaCalificacion, $record instanceof CriterioEvaluacion => 'academica.evaluacion.criterios.gestionar',
            $record instanceof AsignacionDocente => 'academica.curriculo.gestionar',
            $record instanceof Asistencia => 'academica.asistencia.gestionar',
            $record instanceof Matricula => 'academica.matricula.gestionar',
            $record instanceof CalificacionDetalle, $record instanceof CalificacionCompetenciaPeriodo,
            $record instanceof CalificacionFinalArea => 'academica.notas.gestionar',
            default => null,
        };

        if ($permission === null) {
            return false;
        }

        $institution = Institucion::query()->find((int) $institutionIds[0]);
        return $institution !== null && $this->isAcademicManager($user, $institution, [$permission]);
    }

    public function recordGrades(User $user, AsignacionDocente $assignment): bool
    {
        $assignment->loadMissing([
            'seccion.anioEscolar', 'seccion.grado.nivel.sede',
            'malla.anioEscolar', 'malla.grado.nivel.sede', 'malla.area.nivel.sede', 'docente',
        ]);
        $institutionIds = [
            $assignment->seccion?->anioEscolar?->institucion_id,
            $assignment->seccion?->grado?->nivel?->sede?->institucion_id,
            $assignment->malla?->anioEscolar?->institucion_id,
            $assignment->malla?->grado?->nivel?->sede?->institucion_id,
            $assignment->malla?->area?->nivel?->sede?->institucion_id,
        ];
        if ($user->es_superadmin) {
            return true;
        }
        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        $institution = Institucion::query()->findOrFail((int) $institutionIds[0]);
        $assignedTeacher = (int) ($assignment->docente?->user_id ?? 0) === (int) $user->id;

        return ($assignedTeacher || $this->isAcademicManager($user, $institution, ['academica.notas.gestionar']))
            && $this->permissions->allows($user, $institution, 'academica.notas.gestionar');
    }

    public function recordAttendance(User $user, AsignacionDocente $assignment): bool
    {
        $assignment->loadMissing([
            'seccion.anioEscolar', 'seccion.grado.nivel.sede',
            'malla.anioEscolar', 'malla.grado.nivel.sede', 'malla.area.nivel.sede', 'docente',
        ]);
        $institutionIds = [
            $assignment->seccion?->anioEscolar?->institucion_id,
            $assignment->seccion?->grado?->nivel?->sede?->institucion_id,
            $assignment->malla?->anioEscolar?->institucion_id,
            $assignment->malla?->grado?->nivel?->sede?->institucion_id,
            $assignment->malla?->area?->nivel?->sede?->institucion_id,
        ];
        if ($user->es_superadmin) {
            return true;
        }
        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        $institution = Institucion::query()->findOrFail((int) $institutionIds[0]);
        $assignedTeacher = (int) ($assignment->docente?->user_id ?? 0) === (int) $user->id;

        return ($assignedTeacher || $this->isAcademicManager($user, $institution, ['academica.asistencia.gestionar']))
            && $this->permissions->allows($user, $institution, 'academica.asistencia.gestionar');
    }

    public function recordGeneralAttendance(User $user, Institucion $institution): bool
    {
        return $this->isAcademicManager($user, $institution, ['academica.asistencia.gestionar'])
            && $this->permissions->allows($user, $institution, 'academica.asistencia.gestionar');
    }

    /** @return list<?int> */
    private function institutionIds(Model $record): array
    {
        return match (true) {
            $record instanceof EscalaCalificacion => [$record->institucion?->id],
            $record instanceof CriterioEvaluacion => [
                $record->malla?->anioEscolar?->institucion_id,
                $record->malla?->grado?->nivel?->sede?->institucion_id,
                $record->malla?->area?->nivel?->sede?->institucion_id,
                $record->competencia?->area?->nivel?->sede?->institucion_id,
                $record->periodo?->anioEscolar?->institucion_id,
            ],
            $record instanceof CalificacionDetalle => [
                $record->matricula?->estudiante?->institucion_id,
                $record->matricula?->anioEscolar?->institucion_id,
                $record->matricula?->seccion?->grado?->nivel?->sede?->institucion_id,
                $record->criterio?->malla?->anioEscolar?->institucion_id,
                $record->criterio?->malla?->grado?->nivel?->sede?->institucion_id,
                $record->criterio?->malla?->area?->nivel?->sede?->institucion_id,
                $record->criterio?->periodo?->anioEscolar?->institucion_id,
            ],
            $record instanceof CalificacionCompetenciaPeriodo => [
                $record->matricula?->estudiante?->institucion_id,
                $record->matricula?->anioEscolar?->institucion_id,
                $record->competencia?->area?->nivel?->sede?->institucion_id,
                $record->periodo?->anioEscolar?->institucion_id,
            ],
            $record instanceof CalificacionFinalArea => [
                $record->matricula?->estudiante?->institucion_id,
                $record->matricula?->anioEscolar?->institucion_id,
                $record->malla?->anioEscolar?->institucion_id,
                $record->malla?->grado?->nivel?->sede?->institucion_id,
                $record->malla?->area?->nivel?->sede?->institucion_id,
            ],
            $record instanceof Asistencia => [
                $record->matricula?->estudiante?->institucion_id,
                $record->matricula?->anioEscolar?->institucion_id,
                $record->matricula?->seccion?->grado?->nivel?->sede?->institucion_id,
                ...($record->asignacion_docente_id !== null
                    ? [$record->asignacion?->seccion?->grado?->nivel?->sede?->institucion_id]
                    : []),
            ],
            $record instanceof AsignacionDocente => [
                $record->seccion?->anioEscolar?->institucion_id,
                $record->seccion?->grado?->nivel?->sede?->institucion_id,
                $record->malla?->anioEscolar?->institucion_id,
                $record->malla?->grado?->nivel?->sede?->institucion_id,
                $record->malla?->area?->nivel?->sede?->institucion_id,
                ...($record->docente?->sede?->institucion_id !== null ? [$record->docente->sede->institucion_id] : [null]),
            ],
            $record instanceof Matricula => [
                $record->estudiante?->institucion_id,
                $record->anioEscolar?->institucion_id,
                $record->seccion?->anioEscolar?->institucion_id,
                $record->seccion?->grado?->nivel?->sede?->institucion_id,
            ],
            default => [],
        };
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

    /** @param list<string> $requiredPermissions */
    private function isAcademicManager(User $user, Institucion $institution, array $requiredPermissions): bool
    {
        return $this->permissions->hasAnyRole($user, $institution, ['promotor_director', 'coordinador_academico'])
            && $this->permissions->allowsAny($user, $institution, $requiredPermissions);
    }
}
