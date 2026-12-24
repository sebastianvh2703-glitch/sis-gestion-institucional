<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AnioEscolar;
use App\Models\AsignacionDocente;
use App\Models\Asistencia;
use App\Models\AuditoriaSistema;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\MallaCurricular;
use App\Models\NivelEducativo;
use App\Models\Sede;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Academic\SiagieExportService;

class SiagieExportsTest extends DemoFeatureTestCase
{
    public function test_nomina_print_view_and_csv_include_sorted_student_data_and_audit(): void
    {
        $enrollment = $this->enrollmentForLevel('Primaria');
        $section = $enrollment->seccion;
        $this->createStudentInSection($enrollment, 'Andrea', 'Abarca', 'Paredes', '73456801', 'EBR26-PRI-002');

        $this->actingAs($this->director);
        $html = $this->get(route('academic.siagie.nomina', ['seccion' => $section->id]))
            ->assertOk()
            ->assertSee('Nómina Oficial de Matrícula')
            ->assertSee($this->institution->nombre_comercial)
            ->assertSee('Andrea')
            ->assertSee('EBR26-PRI-001')
            ->assertSee('Apoderado principal')
            ->assertSee('Secretaría Académica')
            ->assertHeader('Content-Security-Policy')
            ->assertDontSee('cdn.', false)
            ->assertDontSee('fonts.googleapis.com', false);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html->getContent());
        $this->assertDoesNotMatchRegularExpression(
            '/https?:\/\/(?!localhost(?:[:\/]|$)|127\.0\.0\.1(?:[:\/]|$))/i',
            $html->getContent(),
        );

        $csv = $this->get(route('academic.siagie.nomina.csv', ['seccion' => $section->id]))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="nomina-siagie-2026-'.$section->id.'.csv"')
            ->getContent();

        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));
        $this->assertLessThan(
            strpos($csv, 'Salazar,Mendoza,Thiago'),
            strpos($csv, 'Abarca,Paredes,Andrea'),
        );
        $this->assertStringContainsString('Código SIAGIE', $csv);
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id,
            'accion' => 'EXPORTACION_NOMINA_SIAGIE',
            'tabla_afectada' => 'secciones',
            'registro_id' => $section->id,
        ]);
        $this->assertTrue(AuditoriaSistema::query()
            ->where('accion', 'EXPORTACION_NOMINA_SIAGIE')
            ->where('registro_id', $section->id)
            ->get()
            ->contains(fn (AuditoriaSistema $entry): bool =>
                ($entry->valores_nuevos_json['seccion_id'] ?? null) === $section->id
                && ($entry->valores_nuevos_json['formato'] ?? null) === 'csv'));
    }

    public function test_acta_exports_real_period_and_annual_grades_with_audit(): void
    {
        $enrollment = $this->enrollmentForLevel('Primaria');
        $section = $enrollment->seccion;
        $mesh = MallaCurricular::query()->where('grado_id', $section->grado_id)
            ->where('anio_escolar_id', $this->schoolYear->id)->with('area.competencias')->firstOrFail();
        $competency = $mesh->area->competencias->firstOrFail();
        $grade = CalificacionCompetenciaPeriodo::query()
            ->where('matricula_id', $enrollment->id)
            ->where('competencia_id', $competency->id)
            ->where('periodo_id', $this->firstPeriod->id)
            ->firstOrFail();
        $dailyAttendance = Asistencia::query()
            ->where('matricula_id', $enrollment->id)
            ->whereNull('asignacion_docente_id')
            ->whereBetween('fecha', [$this->schoolYear->fecha_inicio, $this->schoolYear->fecha_fin])
            ->pluck('estado');
        $assignment = AsignacionDocente::query()->where('seccion_id', $section->id)->firstOrFail();
        Asistencia::query()->create([
            'matricula_id' => $enrollment->id,
            'fecha' => '2026-12-16',
            'asignacion_docente_id' => $assignment->id,
            'estado' => 'presente',
            'origen' => 'docente_web',
            'usuario_registro_id' => $this->teacher->id,
        ]);

        $this->actingAs($this->director);
        $this->get(route('academic.siagie.acta', [
            'seccion' => $section->id,
            'periodo_id' => $this->firstPeriod->id,
        ]))->assertOk()
            ->assertSee('Acta Consolidada de Evaluación')
            ->assertSee($this->firstPeriod->nombre)
            ->assertSee($competency->nombre)
            ->assertSee((string) $grade->nivel_logro_literal)
            ->assertSee('Tutor(a) / Docente');
        $report = app(SiagieExportService::class)->acta(
            $this->institution,
            $this->mainSite,
            $this->schoolYear,
            $this->director,
            (int) $section->id,
            (int) $this->firstPeriod->id,
            'test',
        );
        $this->assertSame([
            'presentes' => $dailyAttendance->filter(fn (string $state): bool => $state === 'presente')->count(),
            'tardanzas' => $dailyAttendance->filter(fn (string $state): bool => str_starts_with($state, 'tardanza_'))->count(),
            'faltas' => $dailyAttendance->filter(fn (string $state): bool => str_starts_with($state, 'falta_'))->count(),
        ], $report['students'][0]['attendance']);

        $csv = $this->get(route('academic.siagie.acta.csv', [
            'seccion' => $section->id,
            'periodo_id' => $this->firstPeriod->id,
        ]))->assertOk()
            ->assertHeader(
                'Content-Disposition',
                'attachment; filename="acta-siagie-2026-'.$section->id.'-periodo-'.$this->firstPeriod->id.'.csv"',
            )->getContent();
        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));
        $this->assertStringContainsString((string) $grade->nivel_logro_literal, $csv);

        $this->get(route('academic.siagie.acta', ['seccion' => $section->id]))
            ->assertOk()
            ->assertSee('Consolidado anual')
            ->assertSee('Aprobado');

        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id,
            'accion' => 'EXPORTACION_ACTA_SIAGIE',
            'tabla_afectada' => 'secciones',
            'registro_id' => $section->id,
        ]);
        $this->assertTrue(AuditoriaSistema::query()
            ->where('accion', 'EXPORTACION_ACTA_SIAGIE')
            ->where('registro_id', $section->id)
            ->get()
            ->contains(fn (AuditoriaSistema $entry): bool =>
                ($entry->valores_nuevos_json['seccion_id'] ?? null) === $section->id
                && ($entry->valores_nuevos_json['periodo_id'] ?? null) === $this->firstPeriod->id));
    }

    public function test_csv_formula_injection_is_neutralized_for_student_names(): void
    {
        $enrollment = $this->enrollmentForLevel('Primaria');
        $enrollment->estudiante->update(['apellido_paterno' => '=CMD|malicioso']);
        $this->createStudentInSection($enrollment, 'Formula', '+SUM(1,1)', 'Prueba', '73456802', 'EBR26-PRI-003');

        $csv = $this->actingAs($this->director)
            ->get(route('academic.siagie.nomina.csv', ['seccion' => $enrollment->seccion_id]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString("'=CMD|malicioso", $csv);
        $this->assertStringContainsString("'+SUM(1,1)", $csv);
    }

    public function test_non_academic_manager_is_denied_and_foreign_site_or_tenant_sections_are_hidden(): void
    {
        $section = $this->enrollmentForLevel('Primaria')->seccion;
        $cashier = User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail();

        $this->actingAs($cashier)
            ->get(route('academic.siagie.nomina', ['seccion' => $section->id]))
            ->assertForbidden();
        $this->get(route('academic.siagie.acta', ['seccion' => $section->id]))
            ->assertForbidden();

        $otherSite = Sede::query()->create([
            'institucion_id' => $this->institution->id,
            'codigo_local' => 'QA-02',
            'nombre' => 'Sede no activa',
            'es_principal' => false,
            'activo' => true,
        ]);
        $otherSiteSection = $this->createSection($otherSite, $this->schoolYear, 'QA-PRI-02');
        $otherYear = AnioEscolar::query()->create([
            'institucion_id' => $this->institution->id,
            'anio' => 2025,
            'nombre' => 'Año Escolar 2025',
            'fecha_inicio' => '2025-03-01',
            'fecha_fin' => '2025-12-20',
            'estado' => 'cerrado',
        ]);
        $otherYearSection = Seccion::query()->create([
            'anio_escolar_id' => $otherYear->id,
            'grado_id' => $section->grado_id,
            'nombre' => 'Año anterior',
            'aforo_maximo' => 20,
            'turno' => 'manana',
            'activo' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->postJson('/saas/instituciones', $this->onboardingPayload())
            ->assertCreated();
        $otherInstitution = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $otherInstitutionSite = $otherInstitution->sedes()->firstOrFail();
        $otherInstitutionYear = AnioEscolar::query()->where('institucion_id', $otherInstitution->id)->firstOrFail();
        $otherInstitutionSection = $this->createSection(
            $otherInstitutionSite,
            $otherInstitutionYear,
            'QA-PRI-01',
        );

        $this->actingAs($this->director)
            ->get(route('academic.siagie.nomina', ['seccion' => $otherSiteSection->id]))
            ->assertNotFound();
        $this->get(route('academic.siagie.nomina', ['seccion' => $otherYearSection->id]))
            ->assertNotFound();
        $this->get(route('academic.siagie.acta', ['seccion' => $otherInstitutionSection->id]))
            ->assertNotFound();
    }

    public function test_section_listing_shows_siagie_links_only_to_users_authorized_for_exports(): void
    {
        $section = $this->enrollmentForLevel('Primaria')->seccion;

        $this->actingAs($this->director)
            ->get(route('academic.sections.index'))
            ->assertOk()
            ->assertSee(route('academic.siagie.nomina', ['seccion' => $section->id]), false)
            ->assertSee(route('academic.siagie.nomina.csv', ['seccion' => $section->id]), false)
            ->assertSee(route('academic.siagie.acta', ['seccion' => $section->id]), false)
            ->assertSee(route('academic.siagie.acta.csv', ['seccion' => $section->id]), false)
            ->assertSee('Nómina SIAGIE')
            ->assertSee('Acta SIAGIE');

        $this->actingAs($this->teacher)
            ->get(route('academic.sections.index'))
            ->assertForbidden();
    }

    private function createStudentInSection(
        Matricula $template,
        string $names,
        string $paternal,
        string $maternal,
        string $document,
        string $siagieCode,
    ): Matricula {
        $student = $template->estudiante->replicate();
        $student->fill([
            'user_id' => null,
            'codigo_estudiante_siagie' => $siagieCode,
            'numero_documento' => $document,
            'nombres' => $names,
            'apellido_paterno' => $paternal,
            'apellido_materno' => $maternal,
        ])->save();

        return Matricula::query()->create([
            'codigo_matricula' => 'QA-'.$siagieCode,
            'anio_escolar_id' => $template->anio_escolar_id,
            'estudiante_id' => $student->id,
            'seccion_id' => $template->seccion_id,
            'fecha_matricula' => '2026-03-02',
            'tipo_matricula' => 'regular',
            'condicion' => 'promovido',
            'estado' => 'matriculado',
            'usuario_registro_id' => $this->director->id,
        ]);
    }

    private function createSection(
        Sede $site,
        AnioEscolar $year,
        string $code,
    ): Seccion {
        $level = NivelEducativo::query()->create([
            'sede_id' => $site->id,
            'codigo_modular' => $code.'-MOD',
            'nombre' => 'Primaria',
            'tipo_calificacion' => 'literal',
            'activo' => true,
        ]);
        $grade = Grado::query()->create([
            'nivel_id' => $level->id,
            'codigo_siagie' => $code,
            'nombre' => 'Primer grado',
            'orden' => 1,
            'edad_normativa' => 6,
        ]);

        return Seccion::query()->create([
            'anio_escolar_id' => $year->id,
            'grado_id' => $grade->id,
            'nombre' => 'A',
            'aforo_maximo' => 20,
            'turno' => 'manana',
            'activo' => true,
        ]);
    }
}
