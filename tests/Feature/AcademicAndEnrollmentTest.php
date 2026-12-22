<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AsignacionDocente;
use App\Models\Estudiante;
use App\Models\MallaCurricular;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\Sede;
use App\Models\Seccion;

class AcademicAndEnrollmentTest extends DemoFeatureTestCase
{
    public function test_new_guardian_duplicates_are_validation_errors_and_phone_is_copied_to_user(): void
    {
        $this->actingAs($this->director);
        $payload = [
            'tipo_documento' => 'DNI', 'numero_documento' => '79990301', 'nombres' => 'Lucía',
            'apellido_paterno' => 'Prueba', 'fecha_nacimiento' => '2018-04-12', 'sexo' => 'F',
            'tiene_discapacidad' => false, 'estado_general' => 'activo',
            'apoderados' => [[
                'apoderado_id' => null, 'parentesco' => 'madre', 'es_responsable_economico' => true,
                'es_contacto_emergencia' => true, 'autorizado_recojo' => true, 'vive_con_estudiante' => true,
                'nuevo' => [
                    'tipo_documento' => 'DNI', 'numero_documento' => '74440002', 'nombres' => 'Lucía',
                    'apellido_paterno' => 'Apoderada', 'email' => $this->guardianUser->email,
                    'password' => 'FamiliaNueva2026!', 'telefono_principal' => '+51 900 444 001',
                    'parentesco_principal' => 'madre',
                ],
            ]],
        ];
        $this->postJson('/administracion/estudiantes', $payload)->assertUnprocessable()
            ->assertJsonValidationErrors('apoderados.0.nuevo.email');
        $this->assertDatabaseMissing('estudiantes', ['numero_documento' => '79990301']);

        $payload['numero_documento'] = '79990302';
        $payload['apoderados'][0]['nuevo']['numero_documento'] = '74440003';
        $payload['apoderados'][0]['nuevo']['email'] = 'lucia.apoderada.nueva@innova-ebr.demo';
        $response = $this->postJson('/administracion/estudiantes', $payload)->assertCreated();
        $student = \App\Models\Estudiante::query()->with('apoderados.user')->findOrFail((int) $response->json('data.id'));
        $newGuardian = $student->apoderados->firstOrFail();
        $this->assertSame('+51 900 444 001', $newGuardian->user?->telefono_movil);
    }

    public function test_enrollment_screen_explains_when_every_active_student_is_already_enrolled(): void
    {
        $this->actingAs($this->director)
            ->get('/administracion/matriculas')
            ->assertOk()
            ->assertSee('No hay estudiantes disponibles para matricular este año. Registra un estudiante nuevo o revisa su matrícula actual.')
            ->assertSee('aria-describedby="enrollment-create-note"', false);
    }

    public function test_levels_grades_sections_and_teacher_assignments_validate_grade_compatibility(): void
    {
        $annex = $this->institution->sedes()->where('es_principal', false)->firstOrFail();
        $this->actingAs($this->director)->withSession([
            'institucion_activa_id' => $this->institution->id,
            'sede_activa_id' => $annex->id,
            'anio_escolar_activo_id' => $this->schoolYear->id,
        ]);

        $levelResponse = $this->postJson('/academica/niveles', [
            'codigo_modular' => '15999991', 'nombre' => 'Inicial', 'tipo_calificacion' => 'literal', 'activo' => true,
        ])->assertCreated();
        $levelId = (int) $levelResponse->json('data.id');
        $gradeResponse = $this->postJson("/academica/niveles/{$levelId}/grados", [
            'codigo_siagie' => 'QA03', 'nombre' => '3 Años', 'orden' => 1, 'edad_normativa' => 3,
        ])->assertCreated();
        $gradeId = (int) $gradeResponse->json('data.id');
        $this->postJson('/academica/secciones', [
            'grado_id' => $gradeId, 'nombre' => 'Aula Estrellas', 'aforo_maximo' => 18,
            'turno' => 'manana', 'activo' => true,
        ])->assertCreated();

        $this->withSession([
            'institucion_activa_id' => $this->institution->id,
            'sede_activa_id' => $this->mainSite->id,
            'anio_escolar_activo_id' => $this->schoolYear->id,
        ]);
        $primaryEnrollment = $this->enrollmentForLevel('Primaria');
        $primarySection = $primaryEnrollment->seccion;
        $matchingMesh = MallaCurricular::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('grado_id', $primarySection->grado_id)->whereHas('area', fn ($area) => $area->where('nombre', 'Matemática'))
            ->firstOrFail();
        $otherGradeMesh = MallaCurricular::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->whereHas('grado', fn ($grade) => $grade->where('nivel_id', $primaryEnrollment->seccion->grado->nivel_id)->where('id', '!=', $primarySection->grado_id))
            ->whereHas('area', fn ($area) => $area->where('nombre', 'Matemática'))->firstOrFail();

        $this->postJson('/academica/asignaciones-docentes', [
            'seccion_id' => $primarySection->id, 'malla_curricular_id' => $matchingMesh->id,
            'docente_id' => $this->directorStaff->id, 'es_titular' => true, 'fecha_inicio' => '2026-03-02',
        ])->assertCreated();
        $this->postJson('/academica/asignaciones-docentes', [
            'seccion_id' => $primarySection->id, 'malla_curricular_id' => $otherGradeMesh->id,
            'docente_id' => $this->teacherStaff->id, 'es_titular' => false, 'fecha_inicio' => '2026-03-02',
        ])->assertUnprocessable();
        $this->assertSame(2, AsignacionDocente::query()->where('seccion_id', $primarySection->id)->where('malla_curricular_id', $matchingMesh->id)->count());
        $this->assertDatabaseMissing('asignaciones_docentes', [
            'seccion_id' => $primarySection->id, 'malla_curricular_id' => $otherGradeMesh->id,
        ]);
    }

    public function test_duplicate_enrollments_and_full_sections_are_rejected(): void
    {
        $this->actingAs($this->director);
        $existing = $this->enrollmentForLevel('Inicial');
        $duplicate = $this->postJson('/administracion/matriculas', $this->enrollmentPayload($existing->estudiante, $existing->seccion));
        $duplicate->assertUnprocessable();
        $this->assertDatabaseCount('matriculas', 3);

        $existing->seccion->update(['aforo_maximo' => 1]);
        $newStudent = $this->newStudent(79990201);
        $this->postJson('/administracion/matriculas', $this->enrollmentPayload($newStudent, $existing->seccion))
            ->assertUnprocessable();
        $this->assertDatabaseMissing('matriculas', ['estudiante_id' => $newStudent->id]);
    }

    public function test_section_change_and_withdrawal_update_vacancies_and_record_history(): void
    {
        $this->actingAs($this->director);
        $enrollment = $this->enrollmentForLevel('Inicial');
        $origin = $enrollment->seccion;
        $destination = Seccion::query()->create([
            'anio_escolar_id' => $this->schoolYear->id, 'grado_id' => $origin->grado_id,
            'nombre' => 'B', 'aforo_maximo' => 10, 'turno' => 'tarde', 'activo' => true,
        ]);

        $this->postJson("/administracion/matriculas/{$enrollment->id}/movimientos", [
            'tipo_movimiento' => 'cambio_seccion', 'seccion_destino_id' => $destination->id,
            'motivo' => 'Reorganización de aula', 'fecha_efectiva' => '2026-12-16',
        ])->assertOk();
        $this->assertDatabaseHas('matriculas', ['id' => $enrollment->id, 'seccion_id' => $destination->id, 'estado' => 'matriculado']);
        $this->assertDatabaseHas('movimientos_matricula', [
            'matricula_id' => $enrollment->id, 'seccion_origen_id' => $origin->id,
            'seccion_destino_id' => $destination->id, 'tipo_movimiento' => 'cambio_seccion',
        ]);
        $this->assertSame(0, Matricula::query()->where('seccion_id', $origin->id)->whereIn('estado', ['pre_matriculado', 'matriculado'])->count());
        $this->assertSame(1, Matricula::query()->where('seccion_id', $destination->id)->whereIn('estado', ['pre_matriculado', 'matriculado'])->count());

        $this->postJson("/administracion/matriculas/{$enrollment->id}/movimientos", [
            'tipo_movimiento' => 'retiro', 'motivo' => 'Retiro solicitado por la familia', 'fecha_efectiva' => '2026-12-17',
        ])->assertOk();
        $this->assertDatabaseHas('matriculas', ['id' => $enrollment->id, 'estado' => 'retirado']);
        $this->assertDatabaseHas('estudiantes', ['id' => $enrollment->estudiante_id, 'estado_general' => 'retirado']);
        $this->assertDatabaseHas('movimientos_matricula', ['matricula_id' => $enrollment->id, 'tipo_movimiento' => 'retiro']);
        $this->assertSame(0, Matricula::query()->where('seccion_id', $destination->id)->whereIn('estado', ['pre_matriculado', 'matriculado'])->count());
    }

    private function enrollmentPayload(Estudiante $student, Seccion $section): array
    {
        return [
            'estudiante_id' => $student->id, 'seccion_id' => $section->id,
            'fecha_matricula' => '2026-12-16', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado',
        ];
    }

    private function newStudent(int $document): Estudiante
    {
        return Estudiante::query()->create([
            'institucion_id' => $this->institution->id, 'codigo_estudiante_siagie' => 'ACA-'.$document,
            'tipo_documento' => 'DNI', 'numero_documento' => (string) $document,
            'nombres' => 'Estudiante', 'apellido_paterno' => 'Académico', 'fecha_nacimiento' => '2019-06-01',
            'sexo' => 'F', 'estado_general' => 'activo',
        ]);
    }
}
