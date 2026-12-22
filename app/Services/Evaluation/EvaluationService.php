<?php

declare(strict_types=1);

namespace App\Services\Evaluation;

use App\Exceptions\InstitutionalRuleViolation;
use App\Models\AnioEscolar;
use App\Models\AsignacionDocente;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\CalificacionDetalle;
use App\Models\Competencia;
use App\Models\CriterioEvaluacion;
use App\Models\EscalaCalificacion;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MallaCurricular;
use App\Models\NivelEducativo;
use App\Models\PeriodoEvaluacion;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationCenterService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;

class EvaluationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationCenterService $notifications,
    ) {}

    /** @return array<string, mixed> */
    public function criteriaListing(Institucion $institution, Sede $sede, AnioEscolar $year): array
    {
        Gate::authorize('evaluation.manageCriteria', $institution);
        $this->assertContext($institution, $sede, $year);

        $criteria = CriterioEvaluacion::query()->forInstitution((int) $institution->id)
            ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)
            ->with(['malla.grado.nivel', 'malla.area', 'competencia', 'periodo'])
            ->orderBy('periodo_id')->orderBy('malla_curricular_id')->orderBy('competencia_id')->orderBy('orden')->get();

        $meshes = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->with(['grado.nivel', 'area.competencias'])
            ->orderBy('grado_id')->orderBy('area_id')->get();

        $periods = PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)->orderBy('numero_orden')->get();
        $scales = EscalaCalificacion::query()->forInstitution((int) $institution->id)
            ->with('nivel')->orderBy('nivel_id')->orderByDesc('valor_equivalente')->get();

        return compact('criteria', 'meshes', 'periods', 'scales');
    }

    /** @param array<string, mixed> $data */
    public function saveCriterion(Institucion $institution, Sede $sede, AnioEscolar $year, array $data, ?int $criterionId = null): CriterioEvaluacion
    {
        return DB::transaction(function () use ($institution, $sede, $year, $data, $criterionId): CriterioEvaluacion {
            Gate::authorize('evaluation.manageCriteria', $institution);
            $this->assertContext($institution, $sede, $year, true);

            $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail((int) $data['malla_curricular_id']);
            $competency = Competencia::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->lockForUpdate()->findOrFail((int) $data['competencia_id']);
            $period = PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)
                ->lockForUpdate()->findOrFail((int) $data['periodo_id']);
            Gate::authorize('manage', $competency);

            if ((int) $competency->area_id !== (int) $mesh->area_id) {
                throw new InstitutionalRuleViolation('La competencia debe pertenecer al área curricular de la malla seleccionada.', 'Competencia fuera del área', 422);
            }

            $criterion = $criterionId === null
                ? new CriterioEvaluacion()
                : CriterioEvaluacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                    ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail($criterionId);
            if ($criterion->exists) {
                Gate::authorize('manage', $criterion);
                if ($criterion->calificaciones()->exists()) {
                    throw new InstitutionalRuleViolation('Este criterio ya tiene notas y no puede modificarse para preservar el historial.', 'Criterio con calificaciones', 422);
                }
            }

            $duplicateOrder = CriterioEvaluacion::query()
                ->where('malla_curricular_id', $mesh->id)->where('competencia_id', $competency->id)
                ->where('periodo_id', $period->id)->where('tipo_matriz', $data['tipo_matriz'])
                ->where('orden', $data['orden'])->when($criterion->exists, fn ($query) => $query->where('id', '!=', $criterion->id))
                ->exists();
            if ($duplicateOrder) {
                throw new InstitutionalRuleViolation('Ese orden ya está ocupado por otro criterio de la competencia y periodo.', 'Orden duplicado', 422);
            }

            $weightRows = CriterioEvaluacion::query()
                ->where('malla_curricular_id', $mesh->id)->where('competencia_id', $competency->id)
                ->where('periodo_id', $period->id)->where('tipo_matriz', $data['tipo_matriz'])
                ->when($criterion->exists, fn ($query) => $query->where('id', '!=', $criterion->id))
                ->get(['peso_porcentual']);
            $weightHundredths = $weightRows->sum(fn (CriterioEvaluacion $item): int => (int) round((float) $item->peso_porcentual * 100));
            $requestedHundredths = (int) round((float) $data['peso_porcentual'] * 100);
            $weightTotal = $weightHundredths / 100;
            if ($weightHundredths + $requestedHundredths > 10000) {
                throw new InstitutionalRuleViolation(
                    sprintf('El peso total de esta competencia y periodo no puede superar 100%%. Actualmente suma %.2f%%.', $weightTotal),
                    'Ponderación fuera de rango', 422,
                    ['peso_actual' => $weightTotal, 'peso_disponible' => max(0, 100 - $weightTotal)],
                );
            }

            $criterion->fill(Arr::only($data, ['tipo_matriz', 'nombre', 'peso_porcentual', 'orden']) + [
                'malla_curricular_id' => $mesh->id,
                'competencia_id' => $competency->id,
                'periodo_id' => $period->id,
            ])->save();
            Gate::authorize('manage', $criterion);

            return $criterion->load(['malla.grado.nivel', 'malla.area', 'competencia', 'periodo']);
        });
    }

    public function deleteCriterion(Institucion $institution, Sede $sede, AnioEscolar $year, int $criterionId): void
    {
        DB::transaction(function () use ($institution, $sede, $year, $criterionId): void {
            Gate::authorize('evaluation.manageCriteria', $institution);
            $criterion = CriterioEvaluacion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail($criterionId);
            Gate::authorize('manage', $criterion);

            if ($criterion->calificaciones()->exists()) {
                throw new InstitutionalRuleViolation('El criterio ya tiene calificaciones. Desactívalo o consérvalo para no perder historial.', 'Criterio con calificaciones', 422);
            }
            $criterion->delete();
        });
    }

    /** @return array{periods: Collection, sections: Collection, current_year: int} */
    public function gradeSetup(Institucion $institution, Sede $sede, AnioEscolar $year): array
    {
        Gate::authorize('evaluation.view', $institution);
        $this->assertContext($institution, $sede, $year);

        return [
            'periods' => PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)->orderBy('numero_orden')->get(),
            'sections' => Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('activo', true)->with('grado.nivel')->orderBy('grado_id')->orderBy('nombre')->get(),
            'current_year' => (int) $year->anio,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function assignmentsForSection(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, int $sectionId): array
    {
        Gate::authorize('evaluation.view', $institution);
        $this->assertContext($institution, $sede, $year);
        $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->with('grado.nivel')->findOrFail($sectionId);

        return AsignacionDocente::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('seccion_id', $section->id)
            ->whereDate('fecha_inicio', '<=', today())->where(fn ($query) => $query->whereNull('fecha_fin')->orWhereDate('fecha_fin', '>=', today()))
            ->with(['malla.area', 'docente.user'])->orderBy('malla_curricular_id')->get()
            ->filter(fn (AsignacionDocente $assignment): bool => Gate::allows('recordGrades', $assignment))
            ->map(fn (AsignacionDocente $assignment): array => [
                'id' => $assignment->id,
                'course' => $assignment->malla?->area?->nombre ?? 'Curso',
                'teacher' => $assignment->docente?->user?->name ?? 'Docente asignado',
                'label' => ($assignment->malla?->area?->nombre ?? 'Curso').' · '.($assignment->docente?->user?->name ?? 'Docente'),
            ])->values()->all();
    }

    /** @return array<string, mixed> */
    public function gradeMatrix(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        User $user,
        int $periodId,
        int $assignmentId,
    ): array {
        Gate::authorize('evaluation.view', $institution);
        $assignment = $this->assignment($institution, $sede, $year, $assignmentId);
        Gate::authorize('recordGrades', $assignment);
        $period = PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)->findOrFail($periodId);
        $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->with(['area.nivel', 'grado.nivel'])->findOrFail((int) $assignment->malla_curricular_id);

        $criteria = CriterioEvaluacion::query()->forInstitution((int) $institution->id)
            ->forAnioEscolar((int) $year->id)->where('malla_curricular_id', $mesh->id)
            ->where('periodo_id', $period->id)->where('tipo_matriz', 'academico')
            ->with('competencia')->orderBy('competencia_id')->orderBy('orden')->get();
        $competencies = $criteria->pluck('competencia')->filter()->unique('id')->values();
        $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->findOrFail((int) $assignment->seccion_id);
        $enrollments = Matricula::query()->forInstitution((int) $institution->id)
            ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)
            ->where('seccion_id', $section->id)->where('estado', 'matriculado')
            ->with('estudiante')->orderBy('estudiante_id')->get();

        $enrollmentIds = $enrollments->modelKeys();
        $criterionIds = $criteria->modelKeys();
        $competencyIds = $competencies->pluck('id')->all();
        $scoreMap = CalificacionDetalle::query()->whereIn('matricula_id', $enrollmentIds)
            ->whereIn('criterio_evaluacion_id', $criterionIds)->get()->keyBy(fn (CalificacionDetalle $score): string => $score->matricula_id.':'.$score->criterio_evaluacion_id);
        $consolidatedMap = CalificacionCompetenciaPeriodo::query()->whereIn('matricula_id', $enrollmentIds)
            ->where('periodo_id', $period->id)->whereIn('competencia_id', $competencyIds)
            ->get()->keyBy(fn (CalificacionCompetenciaPeriodo $summary): string => $summary->matricula_id.':'.$summary->competencia_id);
        $scale = EscalaCalificacion::query()->forInstitution((int) $institution->id)
            ->forNivel((int) $mesh->area?->nivel_id)->orderByDesc('valor_equivalente')->get();

        $readOnlyReason = match (true) {
            $period->estado === 'abierto' => null,
            $period->estado === 'cerrado' && $year->permitir_notas_extemporaneas => 'Periodo cerrado: las notas guardadas se marcarán como extemporáneas.',
            $period->estado === 'cerrado' => 'Periodo cerrado: la edición está bloqueada por el año escolar.',
            default => 'Este periodo todavía no está abierto para registrar calificaciones.',
        };
        $extemporaneous = $period->estado === 'cerrado' && $year->permitir_notas_extemporaneas;

        return [
            'assignment' => [
                'id' => $assignment->id,
                'section_id' => $section->id,
                'section' => $section->nombre,
                'grade' => $mesh->grado?->nombre,
                'level' => $mesh->grado?->nivel?->nombre,
                'course' => $mesh->area?->nombre,
                'teacher' => $assignment->docente?->user?->name,
            ],
            'period' => ['id' => $period->id, 'name' => $period->nombre, 'state' => $period->estado],
            'level' => ['id' => $mesh->area?->nivel_id, 'type' => $mesh->area?->nivel?->tipo_calificacion],
            'scale' => $scale->map(fn (EscalaCalificacion $item): array => [
                'code' => $item->codigo, 'label' => $item->etiqueta, 'equivalent' => (float) $item->valor_equivalente,
                'min' => (float) $item->valor_numerico_min, 'max' => (float) $item->valor_numerico_max, 'color' => $item->color_hex,
            ])->values()->all(),
            'criteria' => $criteria->map(fn (CriterioEvaluacion $criterion): array => [
                'id' => $criterion->id, 'competency_id' => $criterion->competencia_id,
                'competency' => $criterion->competencia?->nombre, 'name' => $criterion->nombre,
                'weight' => (float) $criterion->peso_porcentual, 'order' => $criterion->orden,
            ])->values()->all(),
            'competencies' => $competencies->map(fn (Competencia $competency): array => ['id' => $competency->id, 'name' => $competency->nombre])->all(),
            'students' => $enrollments->map(function (Matricula $enrollment) use ($criteria, $competencies, $scoreMap, $consolidatedMap): array {
                return [
                    'matricula_id' => $enrollment->id,
                    'student_id' => $enrollment->estudiante_id,
                    'name' => trim(($enrollment->estudiante?->nombres ?? '').' '.($enrollment->estudiante?->apellido_paterno ?? '').' '.($enrollment->estudiante?->apellido_materno ?? '')),
                    'document' => $enrollment->estudiante?->numero_documento,
                    'scores' => $criteria->map(function (CriterioEvaluacion $criterion) use ($enrollment, $scoreMap): array {
                        $score = $scoreMap->get($enrollment->id.':'.$criterion->id);
                        return [
                            'criterion_id' => $criterion->id,
                            'valor_literal' => $score?->valor_literal,
                            'valor_numerico' => $score?->valor_numerico,
                            'origen' => $score?->origen ?? 'manual',
                        ];
                    })->values()->all(),
                    'conclusions' => $competencies->map(function (Competencia $competency) use ($enrollment, $consolidatedMap): array {
                        $summary = $consolidatedMap->get($enrollment->id.':'.$competency->id);
                        return [
                            'competency_id' => $competency->id,
                            'text' => $summary?->conclusion_descriptiva,
                            'literal' => $summary?->nivel_logro_literal,
                            'numeric' => $summary?->promedio_numerico,
                        ];
                    })->values()->all(),
                ];
            })->values()->all(),
            'read_only' => $readOnlyReason !== null && ! $extemporaneous,
            'read_only_reason' => $readOnlyReason,
            'extemporaneous_allowed' => $extemporaneous,
        ];
    }

    /** @param array<string, mixed> $data
     * @return array{saved: int, consolidated: int, extemporaneous: bool}
     */
    public function saveGrades(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): array
    {
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): array {
            $this->assertContext($institution, $sede, $year, true);
            $assignment = $this->assignment($institution, $sede, $year, (int) $data['asignacion_docente_id'], true);
            Gate::authorize('recordGrades', $assignment);
            $period = PeriodoEvaluacion::query()->where('anio_escolar_id', $year->id)
                ->lockForUpdate()->findOrFail((int) $data['periodo_id']);
            $extemporaneous = $period->estado === 'cerrado' && $year->permitir_notas_extemporaneas;
            if ($period->estado !== 'abierto' && ! $extemporaneous) {
                throw new InstitutionalRuleViolation(
                    $period->estado === 'cerrado'
                        ? 'El periodo está cerrado y el año escolar no permite notas extemporáneas.'
                        : 'Solo se pueden registrar notas cuando el periodo está abierto.',
                    'Edición de notas bloqueada', 422,
                );
            }

            $mesh = MallaCurricular::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->with('area.nivel')->findOrFail((int) $assignment->malla_curricular_id);
            $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail((int) $assignment->seccion_id);
            $criteria = CriterioEvaluacion::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)
                ->where('malla_curricular_id', $mesh->id)->where('periodo_id', $period->id)
                ->where('tipo_matriz', 'academico')->with('competencia')->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $enrollments = Matricula::query()->forInstitution((int) $institution->id)
                ->forSede((int) $sede->id)->forAnioEscolar((int) $year->id)->where('seccion_id', $section->id)
                ->where('estado', 'matriculado')->lockForUpdate()->get()->keyBy('id');
            $scale = EscalaCalificacion::query()->forInstitution((int) $institution->id)
                ->forNivel((int) $mesh->area?->nivel_id)->orderByDesc('valor_equivalente')->get()
                ->keyBy(fn (EscalaCalificacion $item): string => mb_strtoupper($item->codigo));

            if ($criteria->isEmpty()) {
                throw new InstitutionalRuleViolation('No hay criterios académicos para esta asignación y periodo.', 'Grilla sin criterios', 422);
            }

            $enrollmentIds = $enrollments->modelKeys();
            $criterionIds = $criteria->modelKeys();
            $competencyIds = $criteria->pluck('competencia_id')->unique()->values()->all();
            $scoreMap = CalificacionDetalle::query()->whereIn('matricula_id', $enrollmentIds)
                ->whereIn('criterio_evaluacion_id', $criterionIds)->orderBy('id')->lockForUpdate()->get()
                ->keyBy(fn (CalificacionDetalle $score): string => $score->matricula_id.':'.$score->criterio_evaluacion_id);
            $summaryMap = CalificacionCompetenciaPeriodo::query()->whereIn('matricula_id', $enrollmentIds)
                ->where('periodo_id', $period->id)->whereIn('competencia_id', $competencyIds)
                ->orderBy('id')->lockForUpdate()->get()
                ->keyBy(fn (CalificacionCompetenciaPeriodo $summary): string => $summary->matricula_id.':'.$summary->competencia_id);
            $criteriaByCompetency = $criteria->groupBy('competencia_id');

            $saved = 0;
            foreach ($data['calificaciones'] as $studentData) {
                $enrollment = $enrollments->get((int) $studentData['matricula_id']);
                if ($enrollment === null) {
                    throw new InstitutionalRuleViolation('Una matrícula de la grilla ya no pertenece a esta sección activa.', 'Lista de estudiantes desactualizada', 422);
                }

                $changedCompetencies = collect();
                foreach ($studentData['notas'] as $scoreData) {
                    $criterion = $criteria->get((int) $scoreData['criterio_id']);
                    if ($criterion === null) {
                        throw new InstitutionalRuleViolation('Una nota contiene un criterio ajeno al curso o periodo activo.', 'Criterio fuera de contexto', 422);
                    }
                    $this->validateGradeValue($scoreData, (string) $mesh->area?->nivel?->tipo_calificacion, $scale);
                    $literal = filled($scoreData['valor_literal'] ?? null) ? mb_strtoupper(trim((string) $scoreData['valor_literal'])) : null;
                    $numeric = filled($scoreData['valor_numerico'] ?? null)
                        ? round((float) $scoreData['valor_numerico'], 2)
                        : ($literal !== null ? (float) $scale->get($literal)->valor_equivalente : null);
                    $scoreKey = $enrollment->id.':'.$criterion->id;
                    $existingGrade = $scoreMap->get($scoreKey);
                    if ($literal === null && $numeric === null && $existingGrade === null) {
                        continue;
                    }

                    $gradeValues = [
                        'valor_literal' => $literal,
                        'valor_numerico' => $numeric,
                        'comentario_docente' => $scoreData['comentario_docente'] ?? null,
                        'origen' => $scoreData['origen'] ?? 'manual',
                        'es_extemporanea' => $extemporaneous,
                        'docente_registro_id' => $user->id,
                    ];
                    $changed = $existingGrade === null;
                    if ($existingGrade !== null) {
                        $beforeGrade = $existingGrade->only(['valor_literal', 'valor_numerico', 'comentario_docente', 'es_extemporanea']);
                        $existingGrade->fill($gradeValues);
                        $changed = $existingGrade->isDirty();
                        if ($changed) {
                            $existingGrade->save();
                        }
                        $grade = $existingGrade;
                    } else {
                        $beforeGrade = null;
                        $grade = CalificacionDetalle::query()->create($gradeValues + [
                            'matricula_id' => $enrollment->id,
                            'criterio_evaluacion_id' => $criterion->id,
                        ]);
                    }
                    if (! $changed) {
                        continue;
                    }
                    $scoreMap->put($scoreKey, $grade);
                    $changedCompetencies->put((int) $criterion->competencia_id, true);
                    $saved++;
                    if ($extemporaneous) {
                        $this->auditLogger->log(
                            (int) $institution->id, (int) $user->id, 'REGISTRO_NOTA_EXTEMPORANEA',
                            'calificaciones_detalle', (int) $grade->id, $beforeGrade,
                            $grade->only(['valor_literal', 'valor_numerico', 'comentario_docente', 'es_extemporanea']),
                        );
                    }
                }

                $conclusionInputs = collect($studentData['conclusiones'] ?? [])->keyBy('competencia_id');
                foreach ($criteriaByCompetency as $competencyId => $competencyCriteria) {
                    $summaryKey = $enrollment->id.':'.$competencyId;
                    $summary = $summaryMap->get($summaryKey);
                    $grades = $competencyCriteria->map(fn (CriterioEvaluacion $criterion): ?CalificacionDetalle =>
                        $scoreMap->get($enrollment->id.':'.$criterion->id))
                        ->filter(fn (?CalificacionDetalle $detail): bool => $detail !== null && $detail->valor_numerico !== null);
                    $weightedTotal = 0.0;
                    $weightTotal = 0.0;
                    foreach ($grades as $detail) {
                        $criterion = $competencyCriteria->firstWhere('id', (int) $detail->criterio_evaluacion_id);
                        $weight = (float) $criterion?->peso_porcentual;
                        $weightedTotal += (float) $detail->valor_numerico * $weight;
                        $weightTotal += $weight;
                    }
                    $average = $weightTotal > 0 ? round($weightedTotal / $weightTotal, 2) : null;
                    $literal = null;
                    if (in_array($mesh->area?->nivel?->tipo_calificacion, ['literal', 'mixto'], true) && $average !== null) {
                        $literal = $scale->first(fn (EscalaCalificacion $item): bool =>
                            $average >= (float) $item->valor_numerico_min && $average <= (float) $item->valor_numerico_max)?->codigo;
                        $literal ??= $scale->sortBy(fn (EscalaCalificacion $item): float =>
                            abs((float) $item->valor_equivalente - $average))->first()?->codigo;
                    }
                    $conclusionInput = $conclusionInputs->get((string) $competencyId)
                        ?? $conclusionInputs->get((int) $competencyId);
                    $hasConclusionInput = $conclusionInputs->has((string) $competencyId)
                        || $conclusionInputs->has((int) $competencyId);
                    $conclusion = $hasConclusionInput
                        ? ($conclusionInput['conclusion_descriptiva'] ?? null)
                        : $summary?->conclusion_descriptiva;
                    if ($grades->isEmpty() && $summary === null && ! filled($conclusion)) {
                        continue;
                    }
                    $summaryValues = [
                        'nivel_logro_literal' => $literal,
                        'promedio_numerico' => $average,
                        'conclusion_descriptiva' => $conclusion,
                    ];
                    if ($summary === null) {
                        $summary = CalificacionCompetenciaPeriodo::query()->create($summaryValues + [
                            'matricula_id' => $enrollment->id,
                            'competencia_id' => (int) $competencyId,
                            'periodo_id' => $period->id,
                            'bloqueado' => false,
                        ]);
                        $summaryMap->put($summaryKey, $summary);
                    } else {
                        $summary->fill($summaryValues);
                        if ($summary->isDirty()) {
                            if ((bool) $summary->bloqueado && ! $extemporaneous) {
                                throw new InstitutionalRuleViolation(
                                    'El consolidado de esta competencia está bloqueado y no admite cambios ordinarios.',
                                    'Consolidado bloqueado', 422,
                                );
                            }
                            $summary->save();
                        }
                    }
                    if ($summary !== null && (bool) $summary->bloqueado && ! $extemporaneous
                        && $changedCompetencies->has((int) $competencyId)) {
                        throw new InstitutionalRuleViolation(
                            'El consolidado de esta competencia está bloqueado y no admite cambios ordinarios.',
                            'Consolidado bloqueado', 422,
                        );
                    }
                }
            }

            if ($extemporaneous && $saved > 0) {
                $this->notifications->notifyMany(
                    $this->notifications->institutionalUsers($institution, ['promotor_director', 'coordinador_academico', 'docente']),
                    $institution, 'evaluacion', 'notas_extemporaneas', 'alta',
                    'Se registraron notas extemporáneas',
                    'Se guardó una actualización académica fuera del periodo ordinario. Ingresa al módulo para revisar el detalle.',
                    '/academica/calificaciones', ['periodo_id' => (int) $period->id],
                );
            }

            return ['saved' => $saved, 'consolidated' => $criteria->pluck('competencia_id')->unique()->count() * count($data['calificaciones']), 'extemporaneous' => $extemporaneous];
        });
    }
    /** @return array<string, mixed> */
    public function attendanceSetup(Institucion $institution, Sede $sede, AnioEscolar $year, User $user): array
    {
        abort_unless($this->attendancePlanEnabled($institution), 403, 'El módulo de asistencia requiere un plan que lo tenga habilitado.');
        Gate::authorize('evaluation.view', $institution);
        $this->assertContext($institution, $sede, $year);

        $sections = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('activo', true)->with('grado.nivel')
            ->orderBy('grado_id')->orderBy('nombre')->get();

        return [
            'sections' => $sections,
            'current_year' => (int) $year->anio,
            'date' => today()->toDateString(),
            'can_general_attendance' => Gate::allows('evaluation.recordGeneralAttendance', $institution),
        ];
    }

    /** @return array<string, mixed> */
    public function attendanceRoster(
        Institucion $institution,
        Sede $sede,
        AnioEscolar $year,
        User $user,
        string $date,
        int $sectionId,
        ?int $assignmentId,
    ): array {
        $this->assertAttendancePlan($institution);
        $section = Seccion::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->with('grado.nivel')->findOrFail($sectionId);
        $assignment = $assignmentId === null ? null : $this->assignment($institution, $sede, $year, $assignmentId);
        if ($assignment !== null) {
            if ((int) $assignment->seccion_id !== (int) $section->id) {
                throw new InstitutionalRuleViolation('La asignación docente no corresponde a la sección seleccionada.', 'Curso fuera de sección', 422);
            }
            Gate::authorize('recordAttendance', $assignment);
        } else {
            Gate::authorize('evaluation.recordGeneralAttendance', $institution);
        }

        $enrollments = Matricula::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->where('seccion_id', $section->id)->where('estado', 'matriculado')
            ->with('estudiante')->orderBy('estudiante_id')->get();
        $attendance = Asistencia::query()->whereIn('matricula_id', $enrollments->modelKeys())
            ->where('fecha', $date)->when($assignmentId === null,
                fn ($query) => $query->whereNull('asignacion_docente_id'),
                fn ($query) => $query->where('asignacion_docente_id', $assignmentId),
            )->get()->keyBy('matricula_id');

        return [
            'fecha' => $date,
            'section' => ['id' => $section->id, 'name' => $section->nombre, 'grade' => $section->grado?->nombre, 'level' => $section->grado?->nivel?->nombre],
            'assignment' => $assignment ? ['id' => $assignment->id, 'course' => $assignment->malla?->area?->nombre] : null,
            'students' => $enrollments->map(fn (Matricula $enrollment): array => [
                'matricula_id' => $enrollment->id,
                'name' => trim(($enrollment->estudiante?->nombres ?? '').' '.($enrollment->estudiante?->apellido_paterno ?? '').' '.($enrollment->estudiante?->apellido_materno ?? '')),
                'document' => $enrollment->estudiante?->numero_documento,
                'estado' => $attendance->get($enrollment->id)?->estado,
                'observacion' => $attendance->get($enrollment->id)?->observacion,
            ])->values()->all(),
        ];
    }

    /** @param array<string, mixed> $data */
    public function saveAttendance(Institucion $institution, Sede $sede, AnioEscolar $year, User $user, array $data): int
    {
        $this->assertAttendancePlan($institution);
        return DB::transaction(function () use ($institution, $sede, $year, $user, $data): int {
            $lockedInstitution = $institution;
            $this->assertContext($lockedInstitution, $sede, $year, true);
            $section = Seccion::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->lockForUpdate()->findOrFail((int) $data['seccion_id']);
            $assignmentId = filled($data['asignacion_docente_id'] ?? null) ? (int) $data['asignacion_docente_id'] : null;
            if ($assignmentId !== null) {
                $assignment = $this->assignment($lockedInstitution, $sede, $year, $assignmentId, true);
                if ((int) $assignment->seccion_id !== (int) $section->id) {
                    throw new InstitutionalRuleViolation('La asignación docente no corresponde a la sección seleccionada.', 'Curso fuera de sección', 422);
                }
                Gate::authorize('recordAttendance', $assignment);
            } else {
                Gate::authorize('evaluation.recordGeneralAttendance', $lockedInstitution);
            }

            $enrollments = Matricula::query()->forInstitution((int) $lockedInstitution->id)->forSede((int) $sede->id)
                ->forAnioEscolar((int) $year->id)->where('seccion_id', $section->id)->where('estado', 'matriculado')
                ->lockForUpdate()->get()->keyBy('id');
            foreach ($data['asistencias'] as $entry) {
                $enrollmentId = (int) $entry['matricula_id'];
                if (! $enrollments->has($enrollmentId)) {
                    throw new InstitutionalRuleViolation('La lista contiene una matrícula que ya no pertenece a la sección activa.', 'Lista de asistencia desactualizada', 422);
                }
                Asistencia::query()->updateOrCreate(
                    [
                        'matricula_id' => $enrollmentId,
                        'fecha' => $data['fecha'],
                        'asignacion_docente_id' => $assignmentId,
                    ],
                    [
                        'estado' => $entry['estado'],
                        'hora_registro' => $entry['hora_registro'] ?? null,
                        'origen' => 'docente_web',
                        'observacion' => $entry['observacion'] ?? null,
                        'usuario_registro_id' => $user->id,
                    ],
                );
            }

            return count($data['asistencias']);
        });
    }

    private function validateGradeValue(array $data, string $calificationType, Collection $scale): void
    {
        $literal = filled($data['valor_literal'] ?? null) ? mb_strtoupper(trim((string) $data['valor_literal'])) : null;
        $numeric = filled($data['valor_numerico'] ?? null) ? (float) $data['valor_numerico'] : null;
        if ($literal !== null && $numeric !== null) {
            throw new InstitutionalRuleViolation('Cada nota debe ser literal o numérica, pero no ambas a la vez.', 'Calificación ambigua', 422);
        }
        if ($literal !== null && $numeric === null) {
            if ($calificationType === 'vigesimal' || ! $scale->has($literal)) {
                throw new InstitutionalRuleViolation("El valor {$literal} no pertenece a la escala configurada para este nivel.", 'Valor fuera de escala', 422);
            }
        }
        if ($numeric !== null && ($calificationType === 'literal' || $numeric < 0 || $numeric > 20)) {
            throw new InstitutionalRuleViolation('La nota numérica debe estar entre 0 y 20 y corresponder a un nivel vigesimal o mixto.', 'Valor fuera de escala', 422);
        }
    }

    private function assignment(Institucion $institution, Sede $sede, AnioEscolar $year, int $assignmentId, bool $lock = false): AsignacionDocente
    {
        $query = AsignacionDocente::query()->forInstitution((int) $institution->id)->forSede((int) $sede->id)
            ->forAnioEscolar((int) $year->id)->with(['seccion.grado.nivel', 'malla.area.nivel', 'docente']);
        if ($lock) $query->lockForUpdate();
        return $query->findOrFail($assignmentId);
    }

    private function attendancePlanEnabled(Institucion $institution): bool
    {
        return (bool) Auth::user()?->es_superadmin
            || app(\App\Services\Institutional\PlanFeatureAccess::class)->allows($institution, 'asistencia');
    }

    private function assertAttendancePlan(Institucion $institution): void
    {
        if (! $this->attendancePlanEnabled($institution)) {
            throw new InstitutionalRuleViolation('El módulo de asistencia no está incluido en tu plan actual. Solicita una mejora para habilitarlo.', 'Asistencia disponible en plan superior', 403, ['modulo' => 'asistencia']);
        }
    }

    private function assertContext(Institucion $institution, Sede $sede, AnioEscolar $year, bool $lock = false): void
    {
        $sedeQuery = Sede::query()->where('institucion_id', $institution->id)->where('activo', true);
        $yearQuery = AnioEscolar::query()->where('institucion_id', $institution->id)->where('estado', 'activo');
        if ($lock) {
            $yearQuery->lockForUpdate();
        }
        $sedeQuery->findOrFail($sede->id);
        $yearQuery->findOrFail($year->id);
    }
}
