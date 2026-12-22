<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AsignacionDocente;
use App\Models\CalificacionDetalle;
use App\Models\CriterioEvaluacion;
use App\Models\MallaCurricular;
use App\Models\AreaCurricular;
use App\Models\Competencia;
use App\Models\Permission;
use App\Models\User;
use App\Policies\AcademicRecordPolicy;
use App\Policies\EvaluationPolicy;
use App\Services\Evaluation\EvaluationService;
use App\Services\Institutional\RolePermissionAccess;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;

class EvaluationAndAttendanceTest extends DemoFeatureTestCase
{
    public function test_criterion_and_assignment_each_have_one_authoritative_policy_with_explicit_roles(): void
    {
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criterion = CriterioEvaluacion::query()->where('malla_curricular_id', $assignment->malla_curricular_id)->firstOrFail();

        $this->assertInstanceOf(EvaluationPolicy::class, Gate::getPolicyFor(CriterioEvaluacion::class));
        $this->assertInstanceOf(EvaluationPolicy::class, Gate::getPolicyFor(AsignacionDocente::class));
        $this->assertNotInstanceOf(AcademicRecordPolicy::class, Gate::getPolicyFor(CriterioEvaluacion::class));
        $this->assertTrue(Gate::forUser($this->director)->allows('manage', $assignment));
        $this->assertFalse(Gate::forUser($this->teacher)->allows('manage', $assignment));
        $this->assertTrue(Gate::forUser($this->teacher)->allows('recordGrades', $assignment));
        $this->assertTrue(Gate::forUser($this->director)->allows('manage', $criterion));

        $student = User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail();
        foreach ([$this->teacher, $this->guardianUser, $student] as $nonManager) {
            $this->assertFalse(Gate::forUser($nonManager)->allows('manage', $criterion));
            $this->assertFalse(Gate::forUser($nonManager)->allows('manage', $assignment));
        }

        $criteriaPermission = Permission::query()->where('name', 'academica.evaluacion.criterios.gestionar')->firstOrFail();
        $curriculumPermission = Permission::query()->where('name', 'academica.curriculo.gestionar')->firstOrFail();
        $this->role('docente')->permissions()->syncWithoutDetaching([$criteriaPermission->id, $curriculumPermission->id]);
        app(RolePermissionAccess::class)->forgetInstitution((int) $this->institution->id);
        $this->assertFalse(Gate::forUser($this->teacher)->allows('manage', $criterion),
            'A una cuenta docente no le basta recibir un permiso de gestión sin rol académico de gestión.');
        $this->assertFalse(Gate::forUser($this->teacher)->allows('manage', $assignment));
    }

    public function test_criterion_weights_are_summed_as_integer_hundredths(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $mesh = MallaCurricular::query()->findOrFail($assignment->malla_curricular_id);
        $area = AreaCurricular::query()->findOrFail($mesh->area_id);
        $competency = Competencia::query()->create([
            'area_id' => $area->id, 'codigo' => 'QA-WEIGHT-100', 'nombre' => 'Ponderación exacta QA',
            'descripcion' => 'Validación de suma en centésimas.', 'orden' => 99,
        ]);
        $service = app(EvaluationService::class);
        foreach ([['33.33', 1], ['33.33', 2], ['33.34', 3]] as [$weight, $order]) {
            $service->saveCriterion($this->institution, $this->mainSite, $this->schoolYear, [
                'malla_curricular_id' => $mesh->id, 'competencia_id' => $competency->id,
                'periodo_id' => $this->firstPeriod->id, 'tipo_matriz' => 'academico',
                'nombre' => 'Criterio '.$order, 'peso_porcentual' => $weight, 'orden' => $order,
            ]);
        }

        $this->assertSame(10000, (int) round((float) CriterioEvaluacion::query()
            ->where('competencia_id', $competency->id)->sum('peso_porcentual') * 100));
    }

    public function test_grade_matrix_loads_criteria_competencies_and_enrolled_students(): void
    {
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criteria = CriterioEvaluacion::query()->where('periodo_id', $this->firstPeriod->id)
            ->where('malla_curricular_id', $assignment->malla_curricular_id)->get();
        $studentCount = \App\Models\Matricula::query()->where('seccion_id', $enrollment->seccion_id)
            ->where('estado', 'matriculado')->count();

        $this->actingAs($this->teacher)
            ->getJson('/academica/calificaciones/matriz?periodo_id='.$this->firstPeriod->id.'&asignacion_docente_id='.$assignment->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount($criteria->count(), 'data.criteria')
            ->assertJsonCount($criteria->pluck('competencia_id')->unique()->count(), 'data.competencies')
            ->assertJsonCount($studentCount, 'data.students')
            ->assertJsonPath('data.students.0.scores.0.criterion_id', $criteria->first()->id)
            ->assertJsonPath('data.students.0.conclusions.0.competency_id', $criteria->first()->competencia_id);
    }

    public function test_literal_and_mixed_grades_are_saved_and_values_outside_the_level_scale_are_rejected(): void
    {
        $this->actingAs($this->teacher);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criterion = CriterioEvaluacion::query()->where('periodo_id', $this->firstPeriod->id)
            ->where('malla_curricular_id', $assignment->malla_curricular_id)->firstOrFail();
        $payload = $this->gradePayload($assignment->id, $enrollment->id, $criterion->id, $criterion->competencia_id, 'AD');

        $this->putJson('/academica/calificaciones', $payload)->assertOk();
        $this->assertDatabaseHas('calificaciones_detalle', [
            'matricula_id' => $enrollment->id, 'criterio_evaluacion_id' => $criterion->id,
            'valor_literal' => 'AD', 'origen' => 'manual', 'es_extemporanea' => false,
        ]);
        $this->assertDatabaseHas('calificaciones_competencia_periodo', [
            'matricula_id' => $enrollment->id, 'competencia_id' => $criterion->competencia_id,
            'periodo_id' => $this->firstPeriod->id,
        ]);

        $invalid = $this->gradePayload($assignment->id, $enrollment->id, $criterion->id, $criterion->competencia_id, 'Z');
        $this->putJson('/academica/calificaciones', $invalid)->assertUnprocessable();
        $this->assertDatabaseHas('calificaciones_detalle', [
            'matricula_id' => $enrollment->id, 'criterio_evaluacion_id' => $criterion->id, 'valor_literal' => 'AD',
        ]);

        $mesh = MallaCurricular::query()->with('area.nivel')->findOrFail($assignment->malla_curricular_id);
        $mesh->area?->nivel?->update(['tipo_calificacion' => 'mixto']);
        $numericPayload = [
            'asignacion_docente_id' => $assignment->id, 'periodo_id' => $this->firstPeriod->id,
            'calificaciones' => [[
                'matricula_id' => $enrollment->id,
                'notas' => [['criterio_id' => $criterion->id, 'valor_numerico' => 15, 'origen' => 'manual']],
                'conclusiones' => [['competencia_id' => $criterion->competencia_id, 'conclusion_descriptiva' => 'Progreso esperado.']],
            ]],
        ];
        $this->putJson('/academica/calificaciones', $numericPayload)->assertOk();
        $this->assertDatabaseHas('calificaciones_competencia_periodo', [
            'matricula_id' => $enrollment->id, 'competencia_id' => $criterion->competencia_id,
            'periodo_id' => $this->firstPeriod->id, 'nivel_logro_literal' => 'A',
        ]);
    }

    public function test_blocked_competency_consolidate_rejects_ordinary_grade_edits(): void
    {
        $this->actingAs($this->teacher);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criterion = CriterioEvaluacion::query()->where('periodo_id', $this->firstPeriod->id)
            ->where('malla_curricular_id', $assignment->malla_curricular_id)->firstOrFail();
        CalificacionDetalle::query()->where('matricula_id', $enrollment->id)->where('criterio_evaluacion_id', $criterion->id)->delete();
        $summary = \App\Models\CalificacionCompetenciaPeriodo::query()->firstOrCreate([
            'matricula_id' => $enrollment->id, 'competencia_id' => $criterion->competencia_id, 'periodo_id' => $this->firstPeriod->id,
        ], ['bloqueado' => true]);
        $summary->update(['bloqueado' => true, 'nivel_logro_literal' => null, 'promedio_numerico' => null]);

        $this->putJson('/academica/calificaciones', $this->gradePayload(
            $assignment->id, $enrollment->id, $criterion->id, $criterion->competencia_id, 'C',
        ))->assertUnprocessable()->assertJsonPath('title', 'Consolidado bloqueado');
        $this->assertDatabaseMissing('calificaciones_detalle', [
            'matricula_id' => $enrollment->id, 'criterio_evaluacion_id' => $criterion->id,
        ]);
        $this->assertTrue((bool) $summary->fresh()->bloqueado);
    }

    public function test_grade_save_reads_details_and_consolidates_once_per_matrix_not_once_per_cell(): void
    {
        $this->actingAs($this->teacher);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criteria = CriterioEvaluacion::query()->where('periodo_id', $this->firstPeriod->id)
            ->where('malla_curricular_id', $assignment->malla_curricular_id)->get();
        $conclusions = $criteria->pluck('competencia_id')->unique()->map(fn (int $competencyId): array => [
            'competencia_id' => $competencyId, 'conclusion_descriptiva' => 'Consulta agrupada QA.',
        ])->values()->all();
        $payload = [
            'asignacion_docente_id' => $assignment->id, 'periodo_id' => $this->firstPeriod->id,
            'calificaciones' => [[
                'matricula_id' => $enrollment->id,
                'notas' => $criteria->map(fn (CriterioEvaluacion $criterion): array => [
                    'criterio_id' => $criterion->id, 'valor_literal' => 'A', 'origen' => 'manual',
                ])->all(),
                'conclusiones' => $conclusions,
            ]],
        ];
        DB::flushQueryLog();
        DB::enableQueryLog();
        app(EvaluationService::class)->saveGrades($this->institution, $this->mainSite, $this->schoolYear, $this->teacher, $payload);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();
        $detailReads = collect($queries)->filter(fn (array $query): bool =>
            str_starts_with(strtolower(ltrim($query['query'])), 'select') && str_contains($query['query'], 'calificaciones_detalle'))->count();
        $summaryReads = collect($queries)->filter(fn (array $query): bool =>
            str_starts_with(strtolower(ltrim($query['query'])), 'select') && str_contains($query['query'], 'calificaciones_competencia_periodo'))->count();

        $this->assertSame(1, $detailReads);
        $this->assertSame(1, $summaryReads);
    }

    public function test_closed_period_blocks_ordinary_grades_and_allows_audited_extemporaneous_grades_when_enabled(): void
    {
        $this->actingAs($this->teacher);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $criterion = CriterioEvaluacion::query()->where('periodo_id', $this->firstPeriod->id)
            ->where('malla_curricular_id', $assignment->malla_curricular_id)->firstOrFail();
        $this->firstPeriod->update(['estado' => 'cerrado']);

        $payload = $this->gradePayload($assignment->id, $enrollment->id, $criterion->id, $criterion->competencia_id, 'B');
        $this->putJson('/academica/calificaciones', $payload)->assertUnprocessable();
        $this->assertDatabaseMissing('calificaciones_detalle', ['matricula_id' => $enrollment->id, 'criterio_evaluacion_id' => $criterion->id]);

        $this->schoolYear->update(['permitir_notas_extemporaneas' => true]);
        $this->putJson('/academica/calificaciones', $payload)->assertOk();
        $this->assertDatabaseHas('calificaciones_detalle', [
            'matricula_id' => $enrollment->id, 'criterio_evaluacion_id' => $criterion->id,
            'valor_literal' => 'B', 'es_extemporanea' => true,
        ]);
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id, 'accion' => 'REGISTRO_NOTA_EXTEMPORANEA',
            'tabla_afectada' => 'calificaciones_detalle',
        ]);
    }

    public function test_teacher_can_record_attendance_only_for_assigned_courses(): void
    {
        $this->actingAs($this->teacher);
        $enrollment = $this->enrollmentForLevel('Primaria');
        $assignment = AsignacionDocente::query()->where('seccion_id', $enrollment->seccion_id)->firstOrFail();
        $this->putJson('/academica/asistencias', [
            'fecha' => '2026-12-16', 'seccion_id' => $enrollment->seccion_id,
            'asignacion_docente_id' => $assignment->id,
            'asistencias' => [['matricula_id' => $enrollment->id, 'estado' => 'tardanza_justificada']],
        ])->assertOk();
        $this->assertDatabaseHas('asistencias', [
            'matricula_id' => $enrollment->id, 'asignacion_docente_id' => $assignment->id,
            'estado' => 'tardanza_justificada',
        ]);
        $this->assertSame(1, \Illuminate\Support\Facades\DB::table('asistencias')
            ->where('matricula_id', $enrollment->id)->where('asignacion_docente_id', $assignment->id)
            ->whereDate('fecha', '2026-12-16')->count());

        $otherMesh = MallaCurricular::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('grado_id', $enrollment->seccion->grado_id)->where('id', '!=', $assignment->malla_curricular_id)->firstOrFail();
        $unassigned = AsignacionDocente::query()->create([
            'seccion_id' => $enrollment->seccion_id, 'malla_curricular_id' => $otherMesh->id,
            'docente_id' => $this->directorStaff->id, 'es_titular' => false, 'fecha_inicio' => '2026-03-02',
        ]);
        $this->putJson('/academica/asistencias', [
            'fecha' => '2026-12-16', 'seccion_id' => $enrollment->seccion_id,
            'asignacion_docente_id' => $unassigned->id,
            'asistencias' => [['matricula_id' => $enrollment->id, 'estado' => 'presente']],
        ])->assertForbidden();
        $this->assertDatabaseHas('asistencias', [
            'matricula_id' => $enrollment->id, 'asignacion_docente_id' => $assignment->id, 'estado' => 'tardanza_justificada',
        ]);
    }

    /** @return array<string, mixed> */
    private function gradePayload(int $assignmentId, int $enrollmentId, int $criterionId, int $competencyId, string $grade): array
    {
        return [
            'asignacion_docente_id' => $assignmentId, 'periodo_id' => $this->firstPeriod->id,
            'calificaciones' => [[
                'matricula_id' => $enrollmentId,
                'notas' => [['criterio_id' => $criterionId, 'valor_literal' => $grade, 'origen' => 'manual']],
                'conclusiones' => [['competencia_id' => $competencyId, 'conclusion_descriptiva' => 'Avanza según lo esperado.']],
            ]],
        ];
    }
}
