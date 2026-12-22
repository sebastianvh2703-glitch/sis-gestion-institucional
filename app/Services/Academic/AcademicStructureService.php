<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\NivelEducativo;
use App\Models\Sede;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AcademicStructureService
{
    /** @return \Illuminate\Database\Eloquent\Collection<int, NivelEducativo> */
    public function levels(Institucion $institution, Sede $sede): \Illuminate\Database\Eloquent\Collection
    {
        $this->assertSede($institution, $sede);

        return NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with(['grados', 'areas.competencias'])
            ->orderByRaw("CASE nombre WHEN 'Inicial' THEN 1 WHEN 'Primaria' THEN 2 WHEN 'Secundaria' THEN 3 ELSE 4 END")
            ->get();
    }

    public function findLevel(Institucion $institution, Sede $sede, int $levelId): NivelEducativo
    {
        return NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with(['grados', 'areas.competencias'])->findOrFail($levelId);
    }

    /** @param array<string, mixed> $data */
    public function createLevel(Institucion $institution, Sede $sede, array $data): NivelEducativo
    {
        return DB::transaction(function () use ($institution, $sede, $data): NivelEducativo {
            $this->assertSede($institution, $sede, true);
            $level = $sede->nivelesEducativos()->create($data);
            Gate::authorize('manage', $level);

            return $level->load(['grados', 'areas.competencias']);
        });
    }

    /** @param array<string, mixed> $data */
    public function updateLevel(Institucion $institution, Sede $sede, int $levelId, array $data): NivelEducativo
    {
        return DB::transaction(function () use ($institution, $sede, $levelId, $data): NivelEducativo {
            $level = NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($levelId);
            Gate::authorize('manage', $level);
            $level->fill($data)->save();

            return $level->load(['grados', 'areas.competencias']);
        });
    }

    public function deleteLevel(Institucion $institution, Sede $sede, int $levelId): void
    {
        DB::transaction(function () use ($institution, $sede, $levelId): void {
            $level = NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($levelId);
            Gate::authorize('manage', $level);

            if ($level->grados()->exists() || $level->areas()->exists()) {
                throw new InstitutionalRuleViolation('Este nivel ya tiene grados o áreas vinculados. Desactívalo para conservar su historial académico.', 'No se puede eliminar el nivel', 422);
            }

            $level->delete();
        });
    }

    public function findGrade(Institucion $institution, Sede $sede, int $gradeId): Grado
    {
        return Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->with('nivel')->findOrFail($gradeId);
    }

    /** @param array<string, mixed> $data */
    public function createGrade(Institucion $institution, Sede $sede, int $levelId, array $data): Grado
    {
        return DB::transaction(function () use ($institution, $sede, $levelId, $data): Grado {
            $this->assertSede($institution, $sede, true);
            $level = NivelEducativo::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($levelId);
            Gate::authorize('manage', $level);

            return $level->grados()->create($data)->load('nivel');
        });
    }

    /** @param array<string, mixed> $data */
    public function updateGrade(Institucion $institution, Sede $sede, int $levelId, int $gradeId, array $data): Grado
    {
        return DB::transaction(function () use ($institution, $sede, $levelId, $gradeId, $data): Grado {
            $grade = Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($gradeId);
            Gate::authorize('manage', $grade);
            abort_unless((int) $grade->nivel_id === $levelId, 404);
            $grade->fill($data)->save();

            return $grade->load('nivel');
        });
    }

    public function deleteGrade(Institucion $institution, Sede $sede, int $gradeId): void
    {
        DB::transaction(function () use ($institution, $sede, $gradeId): void {
            $grade = Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail($gradeId);
            Gate::authorize('manage', $grade);

            if ($grade->secciones()->exists() || $grade->mallas()->exists()) {
                throw new InstitutionalRuleViolation('Este grado ya tiene secciones o cursos configurados. Conserva el historial y administra su estructura desde el catálogo.', 'No se puede eliminar el grado', 422);
            }

            $grade->delete();
        });
    }

    private function assertSede(Institucion $institution, Sede $sede, bool $lock = false): void
    {
        $query = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        if ($lock) $query->lockForUpdate();
        $query->findOrFail($sede->id);
    }
}
