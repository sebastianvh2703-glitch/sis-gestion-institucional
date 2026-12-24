<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\PersonalInstitucional;
use App\Models\Seccion;
use App\Models\Sede;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AcademicSectionService
{
    /** @return array{sections: \Illuminate\Database\Eloquent\Collection, levels: \Illuminate\Database\Eloquent\Collection, grades: \Illuminate\Database\Eloquent\Collection, tutors: \Illuminate\Database\Eloquent\Collection} */
    public function listing(Institucion $institution, Sede $sede, AnioEscolar $schoolYear): array
    {
        $this->assertContext($institution, $sede, $schoolYear);

        return [
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)
                ->with(['grado.nivel', 'tutor.user', 'asignaciones.malla.area'])
                ->withCount(['matriculas as matriculas_ocupadas_count' => fn ($query) => $query
                    ->whereIn('estado', ['pre_matriculado', 'matriculado'])])
                ->orderBy('grado_id')->orderBy('nombre')->get(),
            'levels' => $sede->nivelesEducativos()->where('activo', true)->with('grados')->get(),
            'grades' => Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->whereHas('nivel', fn ($query) => $query->where('activo', true))
                ->with('nivel')->orderBy('nivel_id')->orderBy('orden')->get(),
            'tutors' => PersonalInstitucional::query()->where('sede_id', $sede->id)->where('estado_laboral', 'activo')
                ->with('user:id,name,nombres,apellido_paterno,apellido_materno')
                ->orderBy('codigo_empleado')->get(),
        ];
    }

    public function find(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $sectionId): Seccion
    {
        return Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $schoolYear->id)->with(['grado.nivel', 'tutor.user'])->withCount('asignaciones')
            ->findOrFail($sectionId);
    }

    /** @param array<string, mixed> $data */
    public function create(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, array $data): Seccion
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $data): Seccion {
            $this->assertContext($institution, $sede, $schoolYear, true);
            $grade = $this->grade($institution, $sede, (int) $data['grado_id']);
            $this->assertTutor($institution, $sede, $data['tutor_id'] ?? null);
            $this->assertNameAvailable($schoolYear, $grade, $data['nombre']);

            $section = $schoolYear->secciones()->create([
                ...Arr::only($data, ['tutor_id', 'nombre', 'aforo_maximo', 'turno', 'aula_fisica', 'google_classroom_id', 'activo']),
                'grado_id' => $grade->id,
            ]);
            Gate::authorize('manage', $section);

            return $this->find($institution, $sede, $schoolYear, (int) $section->id);
        });
    }

    /** @param array<string, mixed> $data */
    public function update(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $sectionId, array $data): Seccion
    {
        return DB::transaction(function () use ($institution, $sede, $schoolYear, $sectionId, $data): Seccion {
            $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($sectionId);
            Gate::authorize('manage', $section);
            $grade = $this->grade($institution, $sede, (int) $data['grado_id']);
            $this->assertTutor($institution, $sede, $data['tutor_id'] ?? null);
            $this->assertNameAvailable($schoolYear, $grade, $data['nombre'], (int) $section->id);

            $section->fill([
                ...Arr::only($data, ['tutor_id', 'nombre', 'aforo_maximo', 'turno', 'aula_fisica', 'google_classroom_id', 'activo']),
                'grado_id' => $grade->id,
            ])->save();

            return $this->find($institution, $sede, $schoolYear, (int) $section->id);
        });
    }

    public function delete(Institucion $institution, Sede $sede, AnioEscolar $schoolYear, int $sectionId): void
    {
        DB::transaction(function () use ($institution, $sede, $schoolYear, $sectionId): void {
            $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $schoolYear->id)->lockForUpdate()->findOrFail($sectionId);
            Gate::authorize('manage', $section);

            if ($section->asignaciones()->exists()) {
                throw new InstitutionalRuleViolation('La sección tiene docentes u horarios asociados. Desactívala para conservar el historial.', 'No se puede eliminar la sección', 422);
            }

            $section->delete();
        });
    }

    private function grade(Institucion $institution, Sede $sede, int $gradeId): Grado
    {
        return Grado::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->whereHas('nivel', fn ($query) => $query->where('activo', true))->findOrFail($gradeId);
    }

    private function assertTutor(Institucion $institution, Sede $sede, mixed $tutorId): void
    {
        if ($tutorId === null || $tutorId === '') return;

        PersonalInstitucional::query()->where('sede_id', $sede->id)->where('estado_laboral', 'activo')
            ->whereHas('user', fn ($user) => $user->where('institucion_id', $institution->id)->where('estado', 'activo'))
            ->findOrFail((int) $tutorId);
    }

    private function assertNameAvailable(AnioEscolar $schoolYear, Grado $grade, string $name, ?int $ignoreId = null): void
    {
        $query = Seccion::query()->where('anio_escolar_id', $schoolYear->id)->where('grado_id', $grade->id)->where('nombre', trim($name));
        if ($ignoreId !== null) $query->where('id', '!=', $ignoreId);
        if ($query->exists()) {
            throw new InstitutionalRuleViolation('Ya existe una sección con ese nombre para el grado y año escolar seleccionados.', 'Sección duplicada', 422);
        }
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
