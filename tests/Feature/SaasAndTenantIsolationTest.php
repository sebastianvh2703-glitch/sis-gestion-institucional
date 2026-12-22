<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaEventoIncidencia;
use App\Models\AlertaRiesgoEstudiantil;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\AreaCurricular;
use App\Models\CajaChica;
use App\Models\CalificacionDetalle;
use App\Models\ChatConversacion;
use App\Models\ChatParticipante;
use App\Models\ComprobanteElectronico;
use App\Models\ConceptoCobro;
use App\Models\CuentaPorCobrar;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\PagoDetalle;
use App\Models\PagoRecibo;
use App\Models\PersonalInstitucional;
use App\Models\Sede;
use App\Models\Seccion;
use App\Models\User;
use App\Models\SuscripcionInstitucion;
use App\Services\Institutional\PlanFeatureAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

class SaasAndTenantIsolationTest extends DemoFeatureTestCase
{
    public function test_superadmin_onboards_a_second_institution_atomically(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/saas/instituciones', $this->onboardingPayload())
            ->assertCreated()
            ->assertJsonPath('success', true);

        $institution = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $director = User::query()->where('email', 'directora+b@colegio.demo')->firstOrFail();
        $subscription = SuscripcionInstitucion::query()->where('institucion_id', $institution->id)->firstOrFail();

        $this->assertDatabaseHas('sedes', ['institucion_id' => $institution->id, 'es_principal' => true]);
        $this->assertDatabaseHas('anios_escolares', ['institucion_id' => $institution->id, 'anio' => 2027, 'estado' => 'activo']);
        $this->assertDatabaseHas('suscripciones_institucion', ['institucion_id' => $institution->id, 'estado' => 'activa']);
        $this->assertDatabaseHas('roles', ['institucion_id' => $institution->id, 'name' => 'promotor_director']);
        $this->assertTrue($director->roles()->where('institucion_id', $institution->id)->where('name', 'promotor_director')->exists());
        $this->assertSame('2026-12-16', $subscription->fecha_inicio->toDateString());
        $this->assertDatabaseHas('personal_institucional', ['user_id' => $director->id, 'sede_id' => $institution->sedes()->value('id')]);
        $this->assertSame(4, \App\Models\EscalaCalificacion::query()->where('institucion_id', $institution->id)->count());
        $this->actingAs($director)->withSession(['institucion_activa_id' => $institution->id])->get('/dashboard')->assertOk();
        $this->assertSame(2, Institucion::query()->count());
    }

    public function test_onboarding_password_validation_uses_clear_spanish_feedback(): void
    {
        $payload = $this->onboardingPayload();
        $payload['admin_password'] = 'Demo2027!QA';
        $payload['admin_password_confirmation'] = 'Demo2027!QA';

        $this->actingAs($this->superAdmin)
            ->postJson('/saas/instituciones', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.admin_password.0', 'La contraseña inicial debe tener al menos 12 caracteres.');
    }

    public function test_onboarding_duplicate_director_document_uses_clear_spanish_feedback(): void
    {
        $payload = $this->onboardingPayload('dni-duplicate');
        $payload['admin_dni'] = (string) $this->director->numero_documento;

        $this->actingAs($this->superAdmin)
            ->postJson('/saas/instituciones', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('errors.admin_dni.0', 'El DNI del director ya está registrado. Verifica el documento o la cuenta existente.');
    }

    public function test_basic_pro_and_enterprise_feature_gates_are_enforced(): void
    {
        $this->actingAs($this->director);
        $subscription = $this->subscription('basico');

        $this->get('/social/comunicados')->assertOk();
        $this->getJson('/tesoreria/conceptos')->assertForbidden();
        $this->getJson('/academica/asistencias')->assertForbidden();
        $this->getJson('/social/agenda')->assertForbidden();
        $this->getJson('/social/chat')->assertForbidden();
        $this->getJson('/academica/alertas-riesgo')->assertForbidden();

        $subscription->update(['plan_id' => $this->planId('pro')]);
        $this->get('/tesoreria/conceptos')->assertOk();
        $this->get('/social/agenda')->assertOk();
        $this->get('/social/chat')->assertOk();
        $this->getJson('/academica/alertas-riesgo')->assertForbidden();
        $this->assertTrue($subscription->plan()->firstOrFail()->marca_blanca);
        $this->assertTrue(app(PlanFeatureAccess::class)->allows($this->institution, 'tesoreria'));

        $subscription->update(['plan_id' => $this->planId('enterprise')]);
        $this->get('/academica/alertas-riesgo')->assertOk();
        $this->assertTrue(app(PlanFeatureAccess::class)->allows($this->institution, 'alertas_riesgo'));
    }

    public function test_explicit_module_overrides_take_precedence_over_plan_slug_defaults(): void
    {
        $subscription = $this->subscription('basico');
        $subscription->update(['limites_override_json' => [
            'modulos_habilitados' => ['tesoreria' => true, 'analitica_avanzada' => true, 'alertas_riesgo' => true, 'comunicados' => false],
        ]]);
        $features = app(PlanFeatureAccess::class);
        $this->assertTrue($features->allowsFromSubscription($subscription->fresh('plan'), 'tesoreria'));
        $this->assertTrue($features->allowsFromSubscription($subscription->fresh('plan'), 'analitica_avanzada'));
        $this->assertTrue($features->allowsFromSubscription($subscription->fresh('plan'), 'alertas_riesgo'));
        $this->assertFalse($features->allowsFromSubscription($subscription->fresh('plan'), 'comunicados'));

        $this->actingAs($this->director)->get('/tesoreria/conceptos')->assertOk();
        $this->get('/academica/alertas-riesgo')->assertOk();
    }

    public function test_same_start_date_subscription_uses_highest_id_as_deterministic_tiebreaker(): void
    {
        $this->subscription('basico');
        $latest = SuscripcionInstitucion::query()->create([
            'institucion_id' => $this->institution->id, 'plan_id' => $this->planId('enterprise'),
            'ciclo' => 'anual', 'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2027-01-01', 'estado' => 'activa',
        ]);

        $this->assertSame($latest->id, app(PlanFeatureAccess::class)->currentSubscription($this->institution)?->id);
    }

    public function test_cancelled_and_missing_subscriptions_block_tenant_access_but_not_superadmin(): void
    {
        $subscription = $this->subscription('pro');
        $subscription->update(['estado' => 'cancelada']);
        $this->actingAs($this->director)->get('/dashboard')->assertRedirect(route('subscription.suspended'));
        $this->getJson('/notificaciones/resumen')->assertForbidden()
            ->assertJsonPath('title', 'Suscripción cancelada')
            ->assertJsonPath('data.estado_suscripcion', 'cancelada');
        $this->get('/suscripcion/estado')->assertOk()->assertSee('La suscripción fue cancelada');
        $this->actingAs($this->superAdmin)->withSession(['institucion_activa_id' => $this->institution->id])
            ->get('/dashboard')->assertOk();

        $subscription->delete();
        $this->actingAs($this->director)->get('/dashboard')->assertRedirect(route('subscription.suspended'));
        $this->getJson('/notificaciones/resumen')->assertForbidden()
            ->assertJsonPath('title', 'La institución no tiene una suscripción vigente')
            ->assertJsonPath('data.estado_suscripcion', 'sin_suscripcion_vigente');
        $this->get('/suscripcion/estado')->assertOk()->assertSee('Sin suscripción vigente');
    }

    public function test_saas_quota_overrides_apply_to_sites_and_enrollments(): void
    {
        $subscription = $this->subscription('basico');
        $this->actingAs($this->director);

        $sitePayload = ['nombre' => 'Sede de prueba', 'es_principal' => false, 'activo' => true];
        $this->postJson('/institucional/sedes', $sitePayload)->assertForbidden();

        $subscription->update(['limites_override_json' => ['max_sedes' => 3, 'max_estudiantes' => 3]]);
        $this->postJson('/institucional/sedes', $sitePayload)->assertCreated();
        $this->postJson('/institucional/sedes', ['nombre' => 'Sede excedida', 'es_principal' => false, 'activo' => true])
            ->assertForbidden();

        $student = $this->newStudent(79990001);
        $section = $this->enrollmentForLevel('Inicial')->seccion;
        $enrollmentPayload = [
            'estudiante_id' => $student->id, 'seccion_id' => $section->id,
            'fecha_matricula' => '2026-12-16', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado',
        ];
        $this->postJson('/administracion/matriculas', $enrollmentPayload)->assertForbidden();

        $subscription->update(['limites_override_json' => ['max_sedes' => 3, 'max_estudiantes' => 4]]);
        $resolvedSubscription = app(\App\Services\Institutional\PlanFeatureAccess::class)->currentSubscription($this->institution);
        $this->assertSame(4, app(\App\Services\Institutional\PlanFeatureAccess::class)->effectiveLimit($resolvedSubscription, 'max_estudiantes'));
        $this->postJson('/administracion/matriculas', $enrollmentPayload)->assertCreated();
        $secondStudent = $this->newStudent(79990002);
        $this->postJson('/administracion/matriculas', [...$enrollmentPayload, 'estudiante_id' => $secondStudent->id])
            ->assertForbidden();
    }

    public function test_non_superadmins_cannot_access_saas_routes(): void
    {
        $this->actingAs($this->director);
        $this->get('/saas/instituciones')->assertForbidden();
        $this->get('/saas/planes')->assertForbidden();
        $this->postJson('/saas/instituciones', $this->onboardingPayload('x'))->assertForbidden();

        $this->actingAs($this->superAdmin);
        $this->get('/saas/instituciones')->assertOk();
        $this->get('/saas/planes')->assertOk();
    }

    public function test_superadmin_can_operate_all_tenant_modules_without_a_staff_profile_or_plan_entitlement(): void
    {
        $this->subscription('basico');
        $response = $this->actingAs($this->superAdmin)->withSession([
            'institucion_activa_id' => $this->institution->id,
        ]);

        $response->get('/tesoreria/caja')->assertOk()->assertSee('Operando como SuperAdmin')->assertSee('Básico');
        $response->get('/social/agenda')->assertOk();
        $response->get('/social/chat')->assertOk();
        $response->get('/academica/asistencias')->assertOk();
        $response->get('/academica/alertas-riesgo')->assertOk();
        $this->assertNull($this->superAdmin->personalInstitucional()->first());
    }

    public function test_superadmin_can_update_a_tenant_subscription_and_its_overrides(): void
    {
        $this->actingAs($this->superAdmin)->putJson("/saas/instituciones/{$this->institution->id}/suscripcion", [
            'plan_id' => $this->planId('enterprise'), 'ciclo' => 'anual', 'estado' => 'activa',
            'fecha_inicio' => '2026-01-01', 'fecha_fin' => '2027-12-31',
            'limites_override_json' => json_encode(['max_sedes' => 8, 'max_estudiantes' => 8500], JSON_THROW_ON_ERROR),
        ])->assertOk();

        $this->assertDatabaseHas('suscripciones_institucion', [
            'institucion_id' => $this->institution->id, 'plan_id' => $this->planId('enterprise'),
            'ciclo' => 'anual', 'estado' => 'activa',
        ]);
        $this->assertSame(8, $this->institution->suscripciones()->firstOrFail()->limites_override_json['max_sedes']);
    }

    public function test_superadmin_can_update_plan_from_catalog_payload(): void
    {
        $plan = \App\Models\PlanSuscripcion::query()->where('slug', 'basico')->firstOrFail();

        $this->actingAs($this->superAdmin)->putJson("/saas/planes/{$plan->id}", [
            'nombre' => $plan->nombre,
            'precio_mensual' => '130.00', 'precio_anual' => '1290.00',
            'max_sedes' => 1, 'max_estudiantes' => 800, 'max_almacenamiento_mb' => 5120,
            'marca_blanca' => false, 'modulos_habilitados' => ['institucional', 'academica', 'comunicados'],
            'activo' => true,
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertDatabaseHas('planes_suscripcion', [
            'id' => $plan->id, 'nombre' => $plan->nombre, 'precio_mensual' => '130.00',
        ]);
    }

    public function test_director_a_cannot_read_or_mutate_records_owned_by_institution_b(): void
    {
        $this->actingAs($this->superAdmin)->postJson('/saas/instituciones', $this->onboardingPayload())->assertCreated();
        $schoolB = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $siteB = $schoolB->sedes()->firstOrFail();
        $yearB = AnioEscolar::query()->where('institucion_id', $schoolB->id)->firstOrFail();
        $directorB = User::query()->where('email', 'directora+b@colegio.demo')->firstOrFail();
        $staffB = PersonalInstitucional::query()->where('user_id', $directorB->id)->firstOrFail();
        $levelB = NivelEducativo::query()->create([
            'sede_id' => $siteB->id, 'codigo_modular' => '90000001', 'nombre' => 'Inicial',
            'tipo_calificacion' => 'literal', 'activo' => true,
        ]);
        $gradeB = Grado::query()->create([
            'nivel_id' => $levelB->id, 'codigo_siagie' => 'B3A', 'nombre' => '3 Años', 'orden' => 1, 'edad_normativa' => 3,
        ]);
        $sectionB = Seccion::query()->create([
            'anio_escolar_id' => $yearB->id, 'grado_id' => $gradeB->id, 'tutor_id' => $staffB->id,
            'nombre' => 'A', 'aforo_maximo' => 20, 'turno' => 'manana', 'activo' => true,
        ]);
        $studentB = $this->newStudent(79990011, $schoolB);
        $enrollmentB = Matricula::query()->create([
            'codigo_matricula' => 'MAT-2027-B-001', 'anio_escolar_id' => $yearB->id, 'estudiante_id' => $studentB->id,
            'seccion_id' => $sectionB->id, 'fecha_matricula' => '2027-01-03', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado', 'usuario_registro_id' => $directorB->id,
        ]);
        $conceptB = ConceptoCobro::query()->create([
            'institucion_id' => $schoolB->id, 'codigo_interno' => 'B-PEN-01', 'nombre' => 'Pensión', 'tipo' => 'pension',
            'monto_base' => '100.00', 'afecto_mora' => false, 'mora_diaria' => '0.00', 'activo' => true,
        ]);
        $accountB = CuentaPorCobrar::query()->create([
            'matricula_id' => $enrollmentB->id, 'concepto_id' => $conceptB->id, 'descripcion_cuota' => 'Cuota B',
            'fecha_emision' => '2027-01-01', 'fecha_vencimiento' => '2027-01-10', 'monto_original' => 100,
            'descuento_beca' => 0, 'mora_acumulada' => 0, 'monto_total' => 100, 'saldo_pendiente' => 50, 'estado' => 'pagado_parcial',
        ]);
        $cashboxB = CajaChica::query()->create([
            'sede_id' => $siteB->id, 'usuario_cajero_id' => $directorB->id, 'fecha_apertura' => '2027-01-01 08:00:00',
            'monto_inicial' => 0, 'estado' => 'abierta',
        ]);
        $paymentB = PagoRecibo::query()->create([
            'sede_id' => $siteB->id, 'caja_id' => $cashboxB->id, 'numero_operacion_interna' => 'B-PAY-0001',
            'fecha_pago' => '2027-01-02 09:00:00', 'metodo_pago' => 'efectivo', 'monto_pagado' => 50,
            'estado' => 'procesado', 'usuario_registro_id' => $directorB->id,
        ]);
        PagoDetalle::query()->create(['pago_id' => $paymentB->id, 'cuenta_por_cobrar_id' => $accountB->id, 'monto_aplicado' => 50]);
        ComprobanteElectronico::query()->create([
            'pago_id' => $paymentB->id, 'tipo_comprobante' => 'boleta', 'serie' => 'B001', 'correlativo' => 1,
            'cliente_tipo_doc' => 'DNI', 'cliente_num_doc' => '79990011', 'cliente_nombre_razon' => 'Estudiante B',
            'subtotal' => 50, 'igv' => 0, 'total' => 50, 'estado_sunat' => 'pendiente_envio',
        ]);
        $eventB = AgendaEventoIncidencia::query()->create([
            'matricula_id' => $enrollmentB->id, 'autor_id' => $directorB->id, 'tipo' => 'tarea', 'titulo' => 'Tarea B',
            'descripcion' => 'Tarea de prueba', 'fecha_evento' => '2027-01-03', 'requiere_firma_padre' => true,
        ]);
        $conversationB = ChatConversacion::query()->create([
            'anio_escolar_id' => $yearB->id, 'tipo' => 'docente_apoderado', 'seccion_id' => $sectionB->id,
            'estudiante_referencia_id' => $studentB->id, 'estado' => 'activa',
        ]);
        ChatParticipante::query()->create([
            'conversacion_id' => $conversationB->id, 'user_id' => $directorB->id, 'rol_en_chat' => 'docente', 'puede_escribir' => true,
        ]);
        $auditB = DB::table('auditoria_sistema')->insertGetId([
            'institucion_id' => $schoolB->id, 'user_id' => $directorB->id, 'accion' => 'TEST_B',
            'tabla_afectada' => 'instituciones', 'registro_id' => $schoolB->id,
            'valores_anteriores_json' => null, 'valores_nuevos_json' => json_encode(['test' => true]),
            'ip_address' => '127.0.0.1', 'user_agent' => 'FeatureTest', 'created_at' => now(),
        ]);

        $this->actingAs($this->director);
        $this->assertIdorDenied($this->getJson("/institucional/sedes/{$siteB->id}"));
        $this->assertIdorDenied($this->putJson("/institucional/sedes/{$siteB->id}", [
            'nombre' => 'Sede B editada', 'es_principal' => false, 'activo' => true,
        ]));
        $this->assertIdorDenied($this->deleteJson("/institucional/sedes/{$siteB->id}"));
        $this->assertIdorDenied($this->getJson("/administracion/personal/{$staffB->id}"));
        $this->assertIdorDenied($this->deleteJson("/administracion/personal/{$staffB->id}"));
        $this->assertIdorDenied($this->getJson("/administracion/estudiantes/{$studentB->id}"));
        $this->assertIdorDenied($this->deleteJson("/administracion/estudiantes/{$studentB->id}"));
        $this->assertIdorDenied($this->getJson("/administracion/matriculas/{$enrollmentB->id}"));
        $this->assertIdorDenied($this->postJson("/administracion/matriculas/{$enrollmentB->id}/movimientos", [
            'tipo_movimiento' => 'retiro', 'motivo' => 'Prueba IDOR', 'fecha_efectiva' => '2027-01-04',
        ]));
        $this->assertIdorDenied($this->postJson("/tesoreria/caja/pagos/{$paymentB->id}/anular"));
        $this->assertIdorDenied($this->postJson("/social/agenda/{$eventB->id}/firmar"));
        $this->assertIdorDenied($this->getJson("/social/chat/{$conversationB->id}/mensajes"));
        $this->assertIdorDenied($this->getJson("/institucional/auditoria/{$auditB}"));
    }

    private function planId(string $slug): int
    {
        return (int) \App\Models\PlanSuscripcion::query()->where('slug', $slug)->value('id');
    }

    private function newStudent(int $document, ?Institucion $institution = null): Estudiante
    {
        return Estudiante::query()->create([
            'institucion_id' => ($institution ?? $this->institution)->id,
            'codigo_estudiante_siagie' => 'TEST-'.$document,
            'tipo_documento' => 'DNI', 'numero_documento' => (string) $document,
            'nombres' => 'Estudiante', 'apellido_paterno' => 'Prueba', 'apellido_materno' => 'QA',
            'fecha_nacimiento' => '2019-05-10', 'sexo' => 'M', 'estado_general' => 'activo',
        ]);
    }

    private function assertIdorDenied(TestResponse $response): void
    {
        $this->assertContains($response->getStatusCode(), [403, 404], $response->getContent());
    }
}
