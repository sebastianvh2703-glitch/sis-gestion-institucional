<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\AreaCurricular;
use App\Models\Competencia;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\MallaCurricular;
use App\Models\NivelEducativo;
use App\Models\Sede;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AcademicCurriculumService
{
    /** @return array{levels: \Illuminate\Database\Eloquent\Collection, meshes: \Illuminate\Database\Eloquent\Collection} */
    public function listing(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): array
    {
        $this->assertContext($institution, $sede, $schoolYear);

        return [
            'levels' => NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->where('activo', true)->with(['grados', 'areas.competencias'])->orderBy('id')->get(),
            'meshes' => MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)
                ->with(['grado.nivel', 'area.competencias', 'asignaciones.seccion', 'asignaciones.docente.user'])
                ->orderBy('grado_id')->orderBy('area_id')->get(),
        ];
    }

    public function findArea(Institucion $institution, Sede $sede, int $areaId): AreaCurricular
    {
        return AreaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with(['nivel', 'competencias'])->findOrFail($areaId);
    }

    /** @param array<string, mixed> $data */
    public function createArea(Institucion $institution, Sede $sede, array $data): AreaCurricular
    {
        return DB::transaction(function () use ($institution, $sede, $data): AreaCurricular {
            $this->assertSede($institution, $sede, true);
            $level = NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->where('activo', true)->lockForUpdate()->findOrFail((int) $data['nivel_id']);
            $area = $level->areas()->create(Arr::only($data, ['codigo_siagie', 'nombre', 'abreviatura', 'es_oficial_minedu', 'orden_libreta']));
            Gate::authorize('manage', $area);

            return $area->load(['nivel', 'competencias']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateArea(Institucion $institution, Sede $sede, int $areaId, array $data): AreaCurricular
    {
        return DB::transaction(function () use ($institution, $sede, $areaId, $data): AreaCurricular {
            $area = AreaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($areaId);
            Gate::authorize('manage', $area);
            $level = NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->where('activo', true)->findOrFail((int) $data['nivel_id']);
            if ((int) $area->nivel_id !== (int) $level->id && ($area->mallas()->exists() || $area->competencias()->exists())) {
                throw new InstitutionalRuleViolation('No se puede cambiar de nivel un área que ya tiene competencias o malla configuradas.', 'Nivel del área bloqueado', 422);
            }
            $area->fill(Arr::only($data, ['codigo_siagie', 'nombre', 'abreviatura', 'es_oficial_minedu', 'orden_libreta']) + ['nivel_id' => $level->id])->save();

            return $this->findArea($institution, $sede, (int) $area->id);
        });
    }

    public function deleteArea(Institucion $institution, Sede $sede, int $areaId): void
    {
        DB::transaction(function () use ($institution, $sede, $areaId): void {
            $area = AreaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($areaId);
            Gate::authorize('manage', $area);

            if ($area->competencias()->exists() || $area->mallas()->exists()) {
                throw new InstitutionalRuleViolation('El área tiene competencias o mallas asociadas. Conserva el área para no perder historial curricular.', 'No se puede eliminar el área', 422);
            }

            $area->delete();
        });
    }

    public function findCompetencia(Institucion $institution, Sede $sede, int $competencyId): Competencia
    {
        return Competencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with('area.nivel')->findOrFail($competencyId);
    }

    /** @param array<string, mixed> $data */
    public function createCompetencia(Institucion $institution, Sede $sede, array $data): Competencia
    {
        return DB::transaction(function () use ($institution, $sede, $data): Competencia {
            $area = $this->area($institution, $sede, (int) $data['area_id']);
            $competency = $area->competencias()->create(Arr::only($data, ['codigo_siagie', 'nombre', 'descripcion', 'orden', 'activo']));
            Gate::authorize('manage', $competency);

            return $competency->load('area.nivel');
        });
    }

    /** @param array<string, mixed> $data */
    public function updateCompetencia(Institucion $institution, Sede $sede, int $competencyId, array $data): Competencia
    {
        return DB::transaction(function () use ($institution, $sede, $competencyId, $data): Competencia {
            $competency = Competencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($competencyId);
            Gate::authorize('manage', $competency);
            $area = $this->area($institution, $sede, (int) $data['area_id']);
            $competency->fill(Arr::only($data, ['codigo_siagie', 'nombre', 'descripcion', 'orden', 'activo']) + ['area_id' => $area->id])->save();

            return $this->findCompetencia($institution, $sede, (int) $competency->id);
        });
    }

    public function deleteCompetencia(Institucion $institution, Sede $sede, int $competencyId): void
    {
        DB::transaction(function () use ($institution, $sede, $competencyId): void {
            $competency = Competencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($competencyId);
            Gate::authorize('manage', $competency);

            if ($competency->criterios()->exists()) {
                throw new InstitutionalRuleViolation('La competencia ya tiene criterios de evaluación y no se puede eliminar.', 'Competencia con historial', 422);
            }

            $competency->delete();
        });
    }

    public function findMesh(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $meshId): MallaCurricular
    {
        return MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->with(['grado.nivel', 'area.competencias'])->findOrFail($meshId);
    }

    /** @param array<string, mixed> $data */
    public function createMesh(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, array $data): MallaCurricular
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $data): MallaCurricular {
            $this->assertContext($institution, $sede, $schoolYear, true);
            [$grade, $area] = $this->gradeAndArea($institution, $sede, (int) $data['grado_id'], (int) $data['area_id']);
            $mesh = $schoolYear->mallas()->create([
                ...Arr::only($data, ['horas_semanales', 'peso_area', 'se_promedia']),
                'grado_id' => $grade->id,
                'area_id' => $area->id,
            ]);
            Gate::authorize('manage', $mesh);

            return $this->findMesh($institution, $sede, $schoolYear, (int) $mesh->id);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateMesh(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $meshId, array $data): MallaCurricular
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $meshId, $data): MallaCurricular {
            $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($meshId);
            Gate::authorize('manage', $mesh);
            [$grade, $area] = $this->gradeAndArea($institution, $sede, (int) $data['grado_id'], (int) $data['area_id']);
            $mesh->fill([
                ...Arr::only($data, ['horas_semanales', 'peso_area', 'se_promedia']),
                'grado_id' => $grade->id,
                'area_id' => $area->id,
            ])->save();

            return $this->findMesh($institution, $sede, $schoolYear, (int) $mesh->id);
        });
    }

    public function deleteMesh(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $meshId): void
    {
        DB::transaction(function () use ($institution, $sede, $schoolYear, $meshId): void {
            $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($meshId);
            Gate::authorize('manage', $mesh);

            if ($mesh->criterios()->exists() || $mesh->asignaciones()->exists()) {
                throw new InstitutionalRuleViolation('La malla tiene criterios o asignaciones docentes. Conserva el historial académico y edítala en su lugar.', 'No se puede eliminar la malla', 422);
            }

            $mesh->delete();
        });
    }

    private function area(Institucion $institution, Sede $sede, int $areaId): AreaCurricular
    {
        return AreaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->whereHas('nivel', fn ($query) => $query->where('activo', true))->findOrFail($areaId);
    }

    /** @return array{Grado, AreaCurricular} */
    private function gradeAndArea(Institucion $institution, Sede $sede, int $gradeId, int $areaId): array
    {
        $grade = Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->whereHas('nivel', fn ($query) => $query->where('activo', true))->findOrFail($gradeId);
        $area = $this->area($institution, $sede, $areaId);

        if ((int) $grade->nivel_id !== (int) $area->nivel_id) {
            throw new InstitutionalRuleViolation('El área curricular y el grado deben pertenecer al mismo nivel educativo.', 'Configuración de malla no válida', 422);
        }

        return [$grade, $area];
    }

    private function assertSede(Institucion $institution, Sede $sede, bool $lock = false): void
    {
        $query = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        if ($lock) $query->lockForUpdate();
        $query->findOrFail($sede->id);
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, bool $lock = false): void
    {
        $this->assertSede($institution, $sede, $lock);
        $query = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        if ($lock) $query->lockForUpdate();
        $query->findOrFail($schoolYear->id);
    }
}
