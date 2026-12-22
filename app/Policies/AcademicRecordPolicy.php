<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AreaCurricular;
use App\Models\Competencia;
use App\Models\Grado;
use App\Models\HorarioClase;
use App\Models\Institucion;
use App\Models\MallaCurricular;
use App\Models\NivelEducativo;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Institutional\RolePermissionAccess;
use Illuminate\Database\Eloquent\Model;

final class AcademicRecordPolicy
{
    public function __construct(private readonly RolePermissionAccess $permissions) {}

    public function manage(User $user, Model $record): bool
    {
        if ($user->es_superadmin) {
            return true;
        }

        $institutionIds = $this->institutionIds($record);
        if (! $this->belongsToUserInstitution($user, $institutionIds)) {
            return false;
        }

        $permission = match (true) {
            $record instanceof NivelEducativo, $record instanceof Grado => 'academica.estructura.gestionar',
            $record instanceof Seccion => 'academica.secciones.gestionar',
            $record instanceof AreaCurricular, $record instanceof Competencia,
            $record instanceof MallaCurricular, $record instanceof HorarioClase => 'academica.curriculo.gestionar',
            default => null,
        };

        return $permission !== null
            && $this->permissions->allows($user, Institucion::query()->findOrFail($institutionIds[0]), $permission);
    }

    public function view(User $user, Model $record): bool
    {
        if ($user->es_superadmin) return true;
        $institutionIds = $this->institutionIds($record);
        if (! $this->belongsToUserInstitution($user, $institutionIds)) return false;
        $institution = Institucion::query()->find((int) $institutionIds[0]);
        if ($institution === null) return false;

        $permissions = match (true) {
            $record instanceof NivelEducativo, $record instanceof Grado => ['academica.estructura.ver', 'academica.estructura.gestionar'],
            $record instanceof Seccion => ['academica.secciones.gestionar'],
            $record instanceof AreaCurricular, $record instanceof Competencia,
            $record instanceof MallaCurricular, $record instanceof HorarioClase => ['academica.curriculo.ver', 'academica.curriculo.gestionar'],
            default => [],
        };

        return $permissions !== [] && $this->permissions->allowsAny($user, $institution, $permissions);
    }

    public function manageInstitution(User $user, ?Institucion $institution): bool
    {
        return $institution !== null && $this->permissions->allowsAny($user, $institution, [
            'academica.estructura.gestionar', 'academica.secciones.gestionar', 'academica.curriculo.gestionar',
        ]);
    }

    /** @return list<?int> All expected links are retained so a missing relationship fails closed. */
    private function institutionIds(Model $record): array
    {
        $record->loadMissing(match (true) {
            $record instanceof NivelEducativo => ['sede'],
            $record instanceof Grado => ['nivel.sede'],
            $record instanceof AreaCurricular => ['nivel.sede'],
            $record instanceof Competencia => ['area.nivel.sede'],
            $record instanceof MallaCurricular => ['anioEscolar', 'grado.nivel.sede', 'area.nivel.sede'],
            $record instanceof Seccion => ['anioEscolar', 'grado.nivel.sede'],
            $record instanceof HorarioClase => [
                'asignacion.seccion.anioEscolar', 'asignacion.seccion.grado.nivel.sede',
                'asignacion.malla.anioEscolar', 'asignacion.malla.area.nivel.sede',
            ],
            default => [],
        });

        return match (true) {
            $record instanceof NivelEducativo => [$record->sede?->institucion_id],
            $record instanceof Grado => [$record->nivel?->sede?->institucion_id],
            $record instanceof AreaCurricular => [$record->nivel?->sede?->institucion_id],
            $record instanceof Competencia => [$record->area?->nivel?->sede?->institucion_id],
            $record instanceof MallaCurricular => [
                $record->anioEscolar?->institucion_id,
                $record->grado?->nivel?->sede?->institucion_id,
                $record->area?->nivel?->sede?->institucion_id,
            ],
            $record instanceof Seccion => [
                $record->anioEscolar?->institucion_id,
                $record->grado?->nivel?->sede?->institucion_id,
            ],
            $record instanceof HorarioClase => [
                $record->asignacion?->seccion?->anioEscolar?->institucion_id,
                $record->asignacion?->seccion?->grado?->nivel?->sede?->institucion_id,
                $record->asignacion?->malla?->anioEscolar?->institucion_id,
                $record->asignacion?->malla?->area?->nivel?->sede?->institucion_id,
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
}
