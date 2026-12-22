<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaEventoIncidencia;
use App\Models\AlertaRiesgoEstudiantil;
use App\Models\AnioEscolar;
use App\Models\AreaCurricular;
use App\Models\Asistencia;
use App\Models\CalificacionCompetenciaPeriodo;
use App\Models\Competencia;
use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\PeriodoEvaluacion;
use App\Models\ProveedorEgreso;
use App\Models\Seccion;
use App\Models\Sede;
use App\Models\User;
use App\Models\CajaChica;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Services\Analytics\AnalyticsService;
use Illuminate\Support\Facades\DB;

class AdvancedAnalyticsTest extends DemoFeatureTestCase
{
    public function test_analytics_access_obeys_role_and_plan_for_html_and_json(): void
    {
        $this->subscription('basico');
        $this->actingAs($this->director)->get('/analitica')->assertForbidden();
        $this->actingAs($this->director)->getJson('/analitica/datos')->assertForbidden();
        $this->actingAs($this->director)->get('/analitica/exportar')->assertForbidden();

        foreach (['pro', 'enterprise'] as $plan) {
            $this->subscription($plan);
            $this->actingAs($this->director)->get('/analitica')->assertOk();
            $this->actingAs($this->director)->getJson('/analitica/datos')->assertOk()->assertJsonPath('success', true);
            $this->actingAs($this->director)->get('/analitica/exportar')->assertOk();
            $coordinator = User::query()->where('email', 'coordinacion@innova-ebr.demo')->firstOrFail();
            $this->actingAs($coordinator)->get('/analitica')->assertOk();
        }

        $this->subscription('basico');
        $this->actingAs($this->superAdmin)->withSession(['institucion_activa_id' => $this->institution->id])
            ->get('/analitica')->assertOk();
        $this->getJson('/analitica/datos')->assertOk();

        $this->subscription('pro');
        foreach ([
            User::query()->where('email', 'docente@innova-ebr.demo')->firstOrFail(),
            User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail(),
            $this->guardianUser,
            User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail(),
        ] as $unauthorized) {
            $this->actingAs($unauthorized)->get('/analitica')->assertForbidden();
            $this->getJson('/analitica/datos')->assertForbidden();
            $this->get('/analitica/exportar')->assertForbidden();
        }
    }

    public function test_basic_plan_shows_explained_pro_badge_in_sidebar(): void
    {
        $this->subscription('basico');
        $this->actingAs($this->director)->get('/dashboard')->assertOk()
            ->assertSee('Analítica avanzada')
            ->assertSee('data-feature-locked', false)
            ->assertSee('>PRO</span>', false);
    }

    public function test_four_analytics_blocks_return_real_portable_aggregates_under_lazy_loading_guard(): void
    {
        $this->actingAs($this->director);
        $response = $this->getJson('/analitica/datos?sede_id=&anio_escolar_id='.$this->schoolYear->id)
            ->assertOk()->assertJsonPath('success', true);
        $data = $response->json('data');

        $this->assertSame(['AD', 'A', 'B', 'C', 'Sin dato'], array_column($data['academic']['distribution'], 'label'));
        $this->assertGreaterThan(0, $data['academic']['results_count']);
        $this->assertNotEmpty($data['academic']['evolution']);
        $this->assertNotEmpty($data['academic']['critical_areas']);
        $this->assertGreaterThan(0, $data['attendance']['summary']['total']);
        $this->assertNotEmpty($data['attendance']['monthly']);
        $this->assertArrayHasKey('projected', $data['finance']['summary']);
        $this->assertCount(4, $data['finance']['aging']);
        $this->assertNotEmpty($data['finance']['by_level']);
        $this->assertNotEmpty($data['commitment']['occupancy']);
        $this->assertGreaterThan(0, $data['commitment']['agenda_signatures']['total']);
        $this->assertFalse($data['commitment']['risk']['available']);
        $this->assertNull($data['commitment']['risk']['total']);
    }

    public function test_all_sites_aggregates_and_filter_ids_are_strictly_tenant_scoped(): void
    {
        $this->actingAs($this->director);
        $before = $this->getJson('/analitica/datos?sede_id=&anio_escolar_id='.$this->schoolYear->id)
            ->assertOk()->json('data');
        $this->assertNull($before['filters']['sede_id']);

        $foreign = $this->createForeignAnalyticsFixture();
        $this->getJson('/analitica/datos?sede_id=&anio_escolar_id='.$this->schoolYear->id)
            ->assertOk()->assertJsonPath('data.academic.results_count', $before['academic']['results_count'])
            ->assertJsonPath('data.attendance.summary.total', $before['attendance']['summary']['total'])
            ->assertJsonPath('data.finance.summary.projected', $before['finance']['summary']['projected'])
            ->assertJsonPath('data.commitment.agenda_signatures.total', $before['commitment']['agenda_signatures']['total']);
        $this->getJson('/analitica/datos?sede_id='.$foreign['site']->id.'&anio_escolar_id='.$this->schoolYear->id)
            ->assertForbidden();
        $this->getJson('/analitica/datos?anio_escolar_id='.$foreign['year']->id)->assertForbidden();
        $this->getJson('/analitica/datos?nivel_id='.$foreign['level']->id)->assertForbidden();
    }

    public function test_csv_has_utf8_bom_escapes_formula_cells_and_keeps_filters(): void
    {
        $area = AreaCurricular::query()->firstOrFail();
        $this->firstPeriod->update(['nombre' => '=HYPERLINK("https://example.invalid","Abrir")']);

        $response = $this->actingAs($this->director)->get('/analitica/exportar?sede_id='.$this->mainSite->id.'&anio_escolar_id='.$this->schoolYear->id.'&nivel_id='.$area->nivel_id);
        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $content = $response->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringContainsString("'=HYPERLINK", $content);
        $this->assertStringContainsString('Rendimiento académico', $content);
    }

    public function test_empty_filter_results_are_zeroed_without_nan_or_broken_charts_payload(): void
    {
        $emptyYear = AnioEscolar::query()->create([
            'institucion_id' => $this->institution->id,
            'anio' => 2027,
            'nombre' => 'Año Escolar 2027',
            'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-12-31',
            'estado' => 'planificacion',
            'permitir_notas_extemporaneas' => false,
        ]);

        $data = $this->actingAs($this->director)->getJson('/analitica/datos?anio_escolar_id='.$emptyYear->id)
            ->assertOk()->json('data');
        $this->assertSame(0, $data['academic']['results_count']);
        $this->assertSame(0, $data['attendance']['summary']['total']);
        $this->assertSame('0.00', $data['finance']['summary']['projected']);
        $this->assertSame([], $data['commitment']['occupancy']);
        $this->assertEquals(0, $data['commitment']['agenda_signatures']['rate']);
        $this->assertStringNotContainsString('NaN', json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function test_enterprise_and_superadmin_get_risk_summary_while_pro_gets_upgrade_state(): void
    {
        $this->subscription('pro');
        $this->actingAs($this->director)->getJson('/analitica/datos')->assertOk()
            ->assertJsonPath('data.commitment.risk.available', false)
            ->assertJsonPath('data.commitment.risk.total', null);

        $this->subscription('enterprise');
        $enterpriseData = $this->actingAs($this->director)->getJson('/analitica/datos')->assertOk()->json('data');
        $this->assertTrue($enterpriseData['commitment']['risk']['available']);
        $this->assertIsInt($enterpriseData['commitment']['risk']['total']);

        $this->subscription('pro');
        $superAdminData = $this->actingAs($this->superAdmin)->withSession(['institucion_activa_id' => $this->institution->id])
            ->getJson('/analitica/datos')->assertOk()->json('data');
        $this->assertTrue($superAdminData['commitment']['risk']['available']);
    }

    public function test_finance_includes_collected_income_and_debt_for_withdrawn_enrollments(): void
    {
        $this->subscription('pro');
        $baselineCollected = (float) $this->actingAs($this->director)
            ->getJson('/analitica/datos?sede_id='.$this->mainSite->id.'&anio_escolar_id='.$this->schoolYear->id)
            ->assertOk()->json('data.finance.summary.collected');
        $enrollment = $this->enrollmentForLevel('Primaria');
        $account = CuentaPorCobrar::query()->where('matricula_id', $enrollment->id)->where('estado', '<>', 'anulado')->firstOrFail();
        $cashbox = CajaChica::query()->create([
            'sede_id' => $this->mainSite->id, 'usuario_cajero_id' => $this->director->id,
            'fecha_apertura' => now(), 'monto_inicial' => '0.00', 'estado' => 'abierta',
        ]);
        $payment = PagoRecibo::query()->create([
            'sede_id' => $this->mainSite->id, 'caja_id' => $cashbox->id,
            'numero_operacion_interna' => 'QA-WITHDRAWN-'.uniqid(), 'fecha_pago' => now(),
            'metodo_pago' => 'efectivo', 'monto_pagado' => '25.00', 'estado' => 'procesado',
            'usuario_registro_id' => $this->director->id,
        ]);
        PagoDetalle::query()->create([
            'pago_id' => $payment->id, 'cuenta_por_cobrar_id' => $account->id, 'monto_aplicado' => '25.00',
        ]);
        $enrollment->update(['estado' => 'retirado']);

        $data = $this->actingAs($this->director)->getJson('/analitica/datos?sede_id='.$this->mainSite->id.'&anio_escolar_id='.$this->schoolYear->id)
            ->assertOk()->json('data');
        $this->assertSame(number_format($baselineCollected + 25, 2, '.', ''), $data['finance']['summary']['collected']);
        $this->assertGreaterThan(0, $data['finance']['summary']['issued_count']);

        $levelScoped = $this->getJson('/analitica/datos?sede_id='.$this->mainSite->id.'&anio_escolar_id='.$this->schoolYear->id.'&nivel_id='.$enrollment->seccion->grado->nivel_id)
            ->assertOk()->json('data.finance.summary');
        $this->assertSame('sede', $levelScoped['expenses_scope']);
        $this->assertFalse($levelScoped['net_scoped']);
    }

    public function test_new_institution_without_school_year_returns_controlled_empty_state(): void
    {
        $institution = Institucion::query()->create([
            'ruc' => '20999888001', 'razon_social' => 'Colegio sin año S.A.C.', 'nombre_comercial' => 'Colegio sin año',
            'codigo_modular_general' => '99000011', 'direccion_fiscal' => 'Lima', 'telefono' => '900000011',
            'email_contacto' => 'sin-anio@example.test', 'configuracion_json' => [], 'activo' => true,
        ]);
        $service = app(AnalyticsService::class);
        $result = $service->dashboard($institution, [], null, null, $this->director);

        $this->assertTrue($result['filters']['empty_state']);
        $this->assertNull($result['filters']['year_id']);
        $this->assertSame([], $result['commitment']['occupancy']);
    }

    /** @return array{site: Sede, year: AnioEscolar, level: NivelEducativo} */
    private function createForeignAnalyticsFixture(): array
    {
        $foreign = Institucion::query()->create([
            'ruc' => '20999888776', 'razon_social' => 'Institución B S.A.C.', 'nombre_comercial' => 'Institución B',
            'codigo_modular_general' => '9900001', 'direccion_fiscal' => 'Lima', 'telefono' => '900000001',
            'email_contacto' => 'contacto@institucion-b.demo', 'configuracion_json' => [], 'activo' => true,
        ]);
        $site = Sede::query()->create([
            'institucion_id' => $foreign->id, 'codigo_local' => '9900001', 'nombre' => 'Sede B', 'direccion' => 'Lima',
            'ubigeo' => '150101', 'telefono' => '900000002', 'es_principal' => true, 'activo' => true,
        ]);
        $year = AnioEscolar::query()->create([
            'institucion_id' => $foreign->id, 'anio' => 2026, 'nombre' => 'Año B 2026', 'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31', 'estado' => 'activo', 'permitir_notas_extemporaneas' => false,
        ]);
        $period = PeriodoEvaluacion::query()->create([
            'anio_escolar_id' => $year->id, 'tipo_periodo' => 'bimestre', 'nombre' => 'I Bimestre B', 'numero_orden' => 1,
            'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2026-03-31', 'estado' => 'abierto',
        ]);
        $level = NivelEducativo::query()->create([
            'sede_id' => $site->id, 'codigo_modular' => '9900002', 'nombre' => 'Primaria', 'tipo_calificacion' => 'literal', 'activo' => true,
        ]);
        $grade = Grado::query()->create(['nivel_id' => $level->id, 'codigo_siagie' => 'B-01', 'nombre' => '1° Primaria B', 'orden' => 1, 'edad_normativa' => 6]);
        $section = Seccion::query()->create([
            'anio_escolar_id' => $year->id, 'grado_id' => $grade->id, 'nombre' => 'B', 'aforo_maximo' => 10,
            'turno' => 'manana', 'activo' => true,
        ]);
        $student = Estudiante::query()->create([
            'institucion_id' => $foreign->id, 'tipo_documento' => 'DNI', 'numero_documento' => '88990011',
            'nombres' => 'Alumno', 'apellido_paterno' => 'Institución', 'apellido_materno' => 'B',
            'fecha_nacimiento' => '2019-01-01', 'sexo' => 'M', 'estado_general' => 'activo',
        ]);
        $enrollment = Matricula::query()->create([
            'codigo_matricula' => 'B-2026-001', 'anio_escolar_id' => $year->id, 'estudiante_id' => $student->id,
            'seccion_id' => $section->id, 'fecha_matricula' => '2026-01-01', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado', 'usuario_registro_id' => $this->director->id,
        ]);
        $area = AreaCurricular::query()->create([
            'nivel_id' => $level->id, 'codigo_siagie' => 'B-AREA', 'nombre' => 'Matemática B', 'abreviatura' => 'MAT',
            'es_oficial_minedu' => true, 'orden_libreta' => 1,
        ]);
        $competency = Competencia::query()->create([
            'area_id' => $area->id, 'codigo_siagie' => 'B-COMP', 'nombre' => 'Resuelve problemas', 'orden' => 1, 'activo' => true,
        ]);
        CalificacionCompetenciaPeriodo::query()->create([
            'matricula_id' => $enrollment->id, 'competencia_id' => $competency->id, 'periodo_id' => $period->id,
            'nivel_logro_literal' => 'C', 'promedio_numerico' => null, 'conclusion_descriptiva' => 'Requiere apoyo.', 'bloqueado' => false,
        ]);
        Asistencia::query()->create([
            'matricula_id' => $enrollment->id, 'fecha' => '2026-02-02', 'estado' => 'falta_injustificada',
            'origen' => 'docente_web', 'usuario_registro_id' => $this->director->id,
        ]);
        $concept = ConceptoCobro::query()->create([
            'institucion_id' => $foreign->id, 'codigo_interno' => 'B-MAT', 'nombre' => 'Matrícula B', 'tipo' => 'matricula',
            'monto_base' => 350, 'afecto_mora' => true, 'mora_diaria' => 0, 'activo' => true,
        ]);
        CuentaPorCobrar::query()->create([
            'matricula_id' => $enrollment->id, 'concepto_id' => $concept->id, 'descripcion_cuota' => 'Matrícula B',
            'fecha_emision' => '2026-01-01', 'fecha_vencimiento' => '2026-02-01', 'monto_original' => 350,
            'descuento_beca' => 0, 'mora_acumulada' => 0, 'monto_total' => 350, 'saldo_pendiente' => 350, 'estado' => 'vencido',
        ]);
        ProveedorEgreso::query()->create([
            'sede_id' => $site->id, 'ruc_proveedor' => '20999888776', 'razon_social_proveedor' => 'Proveedor B',
            'concepto_egreso' => 'Compra de materiales', 'tipo_documento_sustento' => 'factura', 'numero_documento' => 'F001-1',
            'monto' => 50, 'fecha_egreso' => '2026-02-01', 'usuario_registro_id' => $this->director->id,
        ]);
        AgendaEventoIncidencia::query()->create([
            'matricula_id' => $enrollment->id, 'autor_id' => $this->director->id, 'tipo' => 'tarea',
            'titulo' => 'Tarea de prueba B', 'descripcion' => 'Actividad.', 'fecha_evento' => '2026-02-02', 'requiere_firma_padre' => true,
        ]);
        AlertaRiesgoEstudiantil::query()->create([
            'matricula_id' => $enrollment->id, 'tipo_riesgo' => 'academico', 'nivel_severidad' => 'alto',
            'puntaje_riesgo' => 75, 'factores_detectados_json' => ['demo' => true], 'origen_deteccion' => 'regla_sistema',
            'estado_atencion' => 'pendiente',
        ]);

        return ['site' => $site, 'year' => $year, 'level' => $level];
    }
}
