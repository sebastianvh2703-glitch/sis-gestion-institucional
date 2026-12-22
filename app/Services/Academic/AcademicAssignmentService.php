<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\AsignacionDocente;
use App\Models\Institucion;
use App\Models\MallaCurricular;
use App\Models\PersonalInstitucional;
use App\Models\Seccion;
use App\Models\Sede;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AcademicAssignmentService
{
    /** @return array{assignments: \Illuminate\Database\Eloquent\Collection, teachers: \Illuminate\Database\Eloquent\Collection, sections: \Illuminate\Database\Eloquent\Collection} */
    public function listing(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): array
    {
        $this->assertContext($institution, $sede, $schoolYear);

        return [
            'assignments' => AsignacionDocente::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $schoolYear->id)
                ->with(['seccion.grado.nivel', 'malla.area', 'malla.grado', 'docente.user.roles', 'horarios'])
                ->orderBy('seccion_id')->orderBy('malla_curricular_id')->get(),
            'teachers' => PersonalInstitucional::query()->where('sede_id', $sede->id)
                ->where('estado_laboral', 'activo')->whereHas('user', fn ($user) => $user->where('institucion_id', $institution->id)->where('estado', 'activo'))
                ->with(['user.roles' => fn ($roles) => $roles->where('institucion_id', $institution->id)])
                ->orderBy('codigo_empleado')->get(),
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->where('activo', true)
                ->with('grado.nivel')->orderBy('grado_id')->orderBy('nombre')->get(),
        ];
    }

    public function find(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $assignmentId): AsignacionDocente
    {
        return AsignacionDocente::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)
            ->with(['seccion.grado.nivel', 'malla.area', 'malla.grado', 'docente.user.roles', 'horarios'])
            ->findOrFail($assignmentId);
    }

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, array $data): AsignacionDocente
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $data): AsignacionDocente {
            $this->assertContext($institution, $sede, $schoolYear, true);
            [$section, $mesh, $teacher] = $this->resolveTargets($institution, $sede, $schoolYear, $data);
            $this->assertUnique($section, $mesh, $teacher);
            $this->demoteTitularIfNeeded($section, $mesh, (bool) $data['es_titular']);

            $assignment = AsignacionDocente::query()->create([
                ...Arr::only($data, ['es_titular', 'fecha_inicio', 'fecha_fin']),
                'seccion_id' => $section->id,
                'malla_curricular_id' => $mesh->id,
                'docente_id' => $teacher->id,
            ]);
            Gate::authorize('manage', $assignment);

            return $this->find($institution, $sede, $schoolYear, (int) $assignment->id);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $assignmentId, array $data): AsignacionDocente
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $assignmentId, $data): AsignacionDocente {
            $assignment = AsignacionDocente::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($assignmentId);
            Gate::authorize('manage', $assignment);
            [$section, $mesh, $teacher] = $this->resolveTargets($institution, $sede, $schoolYear, $data);
            $this->assertUnique($section, $mesh, $teacher, (int) $assignment->id);
            $this->demoteTitularIfNeeded($section, $mesh, (bool) $data['es_titular'], (int) $assignment->id);

            $assignment->fill([
                ...Arr::only($data, ['es_titular', 'fecha_inicio', 'fecha_fin']),
                'seccion_id' => $section->id,
                'malla_curricular_id' => $mesh->id,
                'docente_id' => $teacher->id,
            ])->save();

            return $this->find($institution, $sede, $schoolYear, (int) $assignment->id);
        });
    }

    public function delete(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $assignmentId): void
    {
        DB::transaction(function () use ($institution, $sede, $schoolYear, $assignmentId): void {
            $assignment = AsignacionDocente::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($assignmentId);
            Gate::authorize('manage', $assignment);

            if ($assignment->horarios()->exists()) {
                throw new InstitutionalRuleViolation('La asignación tiene bloques horarios. Elimina o reasigna primero esos bloques.', 'Asignación con horarios', 422);
            }

            $assignment->delete();
        });
    }

    /** @param array<string, mixed> $data @return array{Seccion, MallaCurricular, PersonalInstitucional} */
    private function resolveTargets(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, array $data): array
    {
        $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->where('activo', true)->findOrFail((int) $data['seccion_id']);
        $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->with('grado')->findOrFail((int) $data['malla_curricular_id']);

        if ((int) $section->grado_id !== (int) $mesh->grado_id) {
            throw new InstitutionalRuleViolation('El curso debe corresponder al mismo grado de la sección asignada.', 'Asignación incompatible', 422);
        }

        $teacher = PersonalInstitucional::query()->where('sede_id', $sede->id)->where('estado_laboral', 'activo')
            ->whereHas('user', fn ($user) => $user->where('institucion_id', $institution->id)->where('estado', 'activo'))
            ->findOrFail((int) $data['docente_id']);

        return [$section, $mesh, $teacher];
    }

    private function assertUnique(Seccion $section, MallaCurricular $mesh, PersonalInstitucional $teacher, ?int $ignoreId = null): void
    {
        $query = AsignacionDocente::query()->where('seccion_id', $section->id)
            ->where('malla_curricular_id', $mesh->id)->where('docente_id', $teacher->id);
        if ($ignoreId !== null) $query->where('id', '!=', $ignoreId);
        if ($query->exists()) {
            throw new InstitutionalRuleViolation('Este docente ya está asignado a la sección y área indicadas.', 'Asignación duplicada', 422);
        }
    }

    private function demoteTitularIfNeeded(Seccion $section, MallaCurricular $mesh, bool $isTitular, ?int $ignoreId = null): void
    {
        if (! $isTitular) return;

        $query = AsignacionDocente::query()->where('seccion_id', $section->id)->where('malla_curricular_id', $mesh->id);
        if ($ignoreId !== null) $query->where('id', '!=', $ignoreId);
        $query->update(['es_titular' => false]);
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, bool $lock = false): void
    {
        $sedeQuery = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        if ($lock) $sedeQuery->lockForUpdate();
        $sedeQuery->findOrFail($sede->id);

        $yearQuery = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        if ($lock) $yearQuery->lockForUpdate();
        $yearQuery->findOrFail($schoolYear->id);
    }
}
