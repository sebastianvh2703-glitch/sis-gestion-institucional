<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AlertaRiesgoEstudiantil;
use App\Models\AgendaEventoIncidencia;
use App\Models\AnioEscolar;
use App\Models\ChatConversacion;
use App\Models\ChatParticipante;
use App\Models\ComunicadoNoticia;
use App\Models\ConceptoCobro;
use App\Models\Estudiante;
use App\Models\Grado;
use App\Models\Institucion;
use App\Models\Matricula;
use App\Models\NivelEducativo;
use App\Models\NotificacionUsuario;
use App\Models\Seccion;
use App\Models\User;
use App\Services\Institutional\InstitutionConfigurationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ComprehensiveAccessMatrixTest extends DemoFeatureTestCase
{
    public function test_all_seven_profiles_render_dashboard_notifications_and_role_route_matrix_without_server_errors(): void
    {
        $profiles = [
            'superadmin' => User::query()->where('email', 'superadmin@sistema.pe')->firstOrFail(),
            'director' => $this->director,
            'coordinador' => User::query()->where('email', 'coordinacion@innova-ebr.demo')->firstOrFail(),
            'docente' => $this->teacher,
            'tesoreria' => User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail(),
            'apoderada' => $this->guardianUser,
            'estudiante' => User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail(),
        ];

        $everyone = array_keys($profiles);
        $directorAndCoordinator = ['superadmin', 'director', 'coordinador'];
        $directorOnly = ['superadmin', 'director'];
        $academicStaff = ['superadmin', 'director', 'coordinador', 'docente'];
        $community = ['superadmin', 'director', 'coordinador', 'docente', 'tesoreria', 'apoderada', 'estudiante'];
        $agendaUsers = ['superadmin', 'director', 'coordinador', 'docente', 'apoderada', 'estudiante'];
        $socialChat = ['superadmin', 'director', 'coordinador', 'docente', 'tesoreria', 'apoderada'];
        $routes = [
            '/dashboard' => $everyone,
            '/notificaciones' => $everyone,
            '/institucional/configuracion' => $directorAndCoordinator,
            '/institucional/sedes' => $directorAndCoordinator,
            '/institucional/anios-escolares' => $directorAndCoordinator,
            '/institucional/roles' => $directorOnly,
            '/institucional/auditoria' => $directorOnly,
            '/analitica' => $directorAndCoordinator,
            '/analitica/datos' => $directorAndCoordinator,
            '/analitica/exportar' => $directorAndCoordinator,
            '/administracion/personal' => $directorOnly,
            '/academica/estructura' => $academicStaff,
            '/academica/secciones' => $directorAndCoordinator,
            '/academica/curriculo' => $academicStaff,
            '/administracion/estudiantes' => $directorAndCoordinator,
            '/administracion/matriculas' => $directorAndCoordinator,
            '/academica/evaluacion/criterios' => $directorAndCoordinator,
            '/academica/calificaciones' => $academicStaff,
            '/academica/asistencias' => $academicStaff,
            '/tesoreria/conceptos' => ['superadmin', 'director', 'tesoreria'],
            '/tesoreria/caja' => ['superadmin', 'director', 'tesoreria'],
            '/social/comunicados' => $community,
            '/social/agenda' => $agendaUsers,
            '/social/chat' => $socialChat,
            '/academica/alertas-riesgo' => ['superadmin'],
            '/saas/instituciones' => ['superadmin'],
        ];

        foreach ($profiles as $profile => $user) {
            $acting = $this->actingAs($user);
            if ($profile === 'superadmin') {
                $acting->withSession(['institucion_activa_id' => $this->institution->id]);
            }

            $acting->get('/dashboard')->assertOk();
            $acting->get('/notificaciones')->assertOk();
            $acting->getJson('/notificaciones/resumen')->assertOk()->assertJsonPath('success', true);

            foreach ($routes as $path => $allowedProfiles) {
                $expected = in_array($profile, $allowedProfiles, true) ? 200 : 403;
                $response = $acting->get($path);
                $this->assertSame(
                    $expected,
                    $response->getStatusCode(),
                    sprintf('Perfil [%s] recibió HTTP %d al abrir [%s]; se esperaba %d.', $profile, $response->getStatusCode(), $path, $expected),
                );
            }
        }
    }

    public function test_sidebar_hides_management_destinations_from_non_manager_profiles(): void
    {
        $managementRoutes = [
            route('institutional.configuration.index'),
            route('institutional.sedes.index'),
            route('institutional.school-years.index'),
            route('academic.sections.index'),
        ];

        foreach ([$this->teacher, $this->guardianUser, User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail()] as $user) {
            $response = $this->actingAs($user)->get('/dashboard')->assertOk();
            foreach ($managementRoutes as $url) {
                $response->assertDontSee('href="'.$url.'"', false);
            }
        }

        $this->actingAs($this->teacher)->get('/dashboard')->assertOk()
            ->assertSee('href="'.route('academic.structure.index').'"', false)
            ->assertSee('href="'.route('academic.curriculum.index').'"', false);

        $this->actingAs($this->director)->get('/dashboard')->assertOk()
            ->assertSee('href="'.route('institutional.sedes.index').'"', false)
            ->assertSee('href="'.route('academic.structure.index').'"', false);
    }

    public function test_plan_matrix_is_enforced_for_html_and_json_requests(): void
    {
        $profiles = [
            'superadmin' => User::query()->where('email', 'superadmin@sistema.pe')->firstOrFail(),
            'director' => $this->director,
            'coordinador' => User::query()->where('email', 'coordinacion@innova-ebr.demo')->firstOrFail(),
            'docente' => $this->teacher,
            'tesoreria' => User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail(),
            'apoderada' => $this->guardianUser,
            'estudiante' => User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail(),
        ];
        $academicManagers = ['superadmin', 'director', 'coordinador'];
        $academicStaff = ['superadmin', 'director', 'coordinador', 'docente'];
        $community = ['superadmin', 'director', 'coordinador', 'docente', 'tesoreria', 'apoderada', 'estudiante'];
        $agendaUsers = ['superadmin', 'director', 'coordinador', 'docente', 'apoderada', 'estudiante'];
        $chatUsers = ['superadmin', 'director', 'coordinador', 'docente', 'tesoreria', 'apoderada'];
        $routes = [
            '/institucional/sedes' => ['roles' => $academicManagers, 'plans' => ['basico', 'pro', 'enterprise']],
            '/academica/estructura' => ['roles' => $academicStaff, 'plans' => ['basico', 'pro', 'enterprise']],
            '/administracion/matriculas' => ['roles' => $academicManagers, 'plans' => ['basico', 'pro', 'enterprise']],
            '/academica/asistencias' => ['roles' => $academicStaff, 'plans' => ['pro', 'enterprise']],
            '/tesoreria/conceptos' => ['roles' => ['superadmin', 'director', 'tesoreria'], 'plans' => ['pro', 'enterprise']],
            '/social/comunicados' => ['roles' => $community, 'plans' => ['basico', 'pro', 'enterprise']],
            '/social/agenda' => ['roles' => $agendaUsers, 'plans' => ['pro', 'enterprise']],
            '/social/chat' => ['roles' => $chatUsers, 'plans' => ['pro', 'enterprise']],
            '/academica/alertas-riesgo' => ['roles' => $academicManagers, 'plans' => ['enterprise']],
            '/analitica' => ['roles' => $academicManagers, 'plans' => ['pro', 'enterprise']],
            '/analitica/datos' => ['roles' => $academicManagers, 'plans' => ['pro', 'enterprise']],
            '/analitica/exportar' => ['roles' => $academicManagers, 'plans' => ['pro', 'enterprise']],
        ];

        foreach (['basico', 'pro', 'enterprise'] as $plan) {
            $this->subscription($plan);

            foreach ($profiles as $profile => $user) {
                $acting = $this->actingAs($user);
                if ($profile === 'superadmin') {
                    $acting->withSession(['institucion_activa_id' => $this->institution->id]);
                }

                foreach ($routes as $path => $rules) {
                    $expected = ($profile === 'superadmin'
                        || (in_array($profile, $rules['roles'], true) && in_array($plan, $rules['plans'], true))) ? 200 : 403;
                    $this->assertSame($expected, $acting->get($path)->getStatusCode(), "HTML: perfil {$profile}, plan {$plan}, ruta {$path}");
                    $this->assertSame($expected, $acting->getJson($path)->getStatusCode(), "JSON: perfil {$profile}, plan {$plan}, ruta {$path}");
                }
            }
        }
    }

    public function test_suspended_and_expired_subscriptions_restrict_tenants_but_keep_logout_and_superadmin_access(): void
    {
        $subscription = $this->subscription('pro');
        $profiles = [
            $this->director,
            User::query()->where('email', 'coordinacion@innova-ebr.demo')->firstOrFail(),
            $this->teacher,
            User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail(),
            $this->guardianUser,
            User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail(),
        ];

        foreach ([
            ['estado' => 'suspendida', 'fecha_fin' => '2027-01-01', 'reason' => 'suspendida'],
            ['estado' => 'activa', 'fecha_fin' => '2026-12-15', 'reason' => 'vencida'],
        ] as $state) {
            $subscription->update([
                'estado' => $state['estado'],
                'fecha_fin' => $state['fecha_fin'],
            ]);

            foreach ($profiles as $user) {
                $this->actingAs($user)->get('/dashboard')->assertRedirect(route('subscription.suspended'));
                $this->get('/suscripcion/estado')->assertOk()->assertSee($state['reason']);
                $this->getJson('/notificaciones/resumen')
                    ->assertForbidden()
                    ->assertJsonPath('success', false)
                    ->assertJsonPath('data.estado_suscripcion', $state['reason']);
                $this->post('/logout')->assertRedirect('/login');
            }

            $this->actingAs($this->superAdmin)
                ->withSession(['institucion_activa_id' => $this->institution->id])
                ->get('/dashboard')->assertOk();
            $this->get('/saas/instituciones')->assertOk();
        }
    }

    public function test_treasury_can_read_communications_and_only_join_allowed_chat_types(): void
    {
        $this->subscription('pro');
        $treasury = User::query()->where('email', 'tesoreria@innova-ebr.demo')->firstOrFail();
        $this->actingAs($treasury);
        $this->get('/social/comunicados')->assertOk();
        $this->postJson('/social/comunicados', [
            'titulo' => 'Publicación no autorizada',
            'contenido_html' => '<p>El perfil financiero no publica anuncios.</p>',
        ])->assertForbidden();

        $sectionId = $this->enrollmentForLevel('Inicial')->seccion_id;
        $allowed = collect(['administracion_apoderado', 'interno_personal'])->map(function (string $type) use ($treasury, $sectionId): ChatConversacion {
            $conversation = ChatConversacion::query()->create([
                'anio_escolar_id' => $this->schoolYear->id,
                'tipo' => $type,
                'seccion_id' => $sectionId,
                'estado' => 'activa',
            ]);
            ChatParticipante::query()->create([
                'conversacion_id' => $conversation->id,
                'user_id' => $this->director->id,
                'rol_en_chat' => 'promotor_director',
                'puede_escribir' => true,
            ]);
            ChatParticipante::query()->create([
                'conversacion_id' => $conversation->id,
                'user_id' => $treasury->id,
                'rol_en_chat' => 'administrativo_tesoreria',
                'puede_escribir' => true,
            ]);

            return $conversation;
        });

        $teacherConversation = ChatConversacion::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('tipo', 'docente_apoderado')->firstOrFail();
        $this->get('/social/chat')->assertOk();
        foreach ($allowed as $conversation) {
            $this->getJson("/social/chat/{$conversation->id}/mensajes")->assertOk();
            $this->postJson("/social/chat/{$conversation->id}/mensajes", ['contenido' => 'Coordinación administrativa.'])
                ->assertCreated();
        }
        $this->getJson("/social/chat/{$teacherConversation->id}/mensajes")->assertNotFound();
        $this->postJson("/social/chat/{$teacherConversation->id}/mensajes", ['contenido' => 'Acceso indebido.'])->assertNotFound();
        $this->postJson("/social/chat/{$allowed->first()->id}/bloquear")->assertForbidden();
    }

    public function test_white_label_entitlement_matches_plan_and_superadmin_override(): void
    {
        $service = app(InstitutionConfigurationService::class);
        $this->subscription('basico');
        $this->assertFalse($service->whiteLabelEnabled($this->institution));
        $this->assertTrue($service->whiteLabelEnabled($this->institution, true));

        Storage::fake('public');
        $payload = [
            'razon_social' => $this->institution->razon_social,
            'nombre_comercial' => $this->institution->nombre_comercial,
            'configuracion' => ['moneda' => 'PEN', 'zona_horaria' => 'America/Lima', 'redondeo' => 2],
            'logo' => UploadedFile::fake()->image('logo.png'),
        ];
        $this->actingAs($this->director)->withHeader('Accept', 'application/json')
            ->put('/institucional/configuracion', $payload)->assertForbidden();

        $this->actingAs($this->superAdmin)->withSession(['institucion_activa_id' => $this->institution->id])
            ->withHeader('Accept', 'application/json')
            ->put('/institucional/configuracion', $payload)->assertOk();

        $this->subscription('pro');
        $this->assertTrue($service->whiteLabelEnabled($this->institution));
        $this->subscription('enterprise');
        $this->assertTrue($service->whiteLabelEnabled($this->institution));
    }

    public function test_private_local_storage_is_not_exposed_by_an_unauthenticated_framework_route(): void
    {
        Storage::disk('local')->put('personal/certificados/private-demo.pdf', 'contenido privado de prueba');

        $this->get('/storage/personal/certificados/private-demo.pdf')->assertNotFound();
    }

    public function test_tenant_b_notifications_and_risk_alerts_cannot_be_read_or_mutated_by_director_a(): void
    {
        $this->actingAs($this->superAdmin)
            ->postJson('/saas/instituciones', $this->onboardingPayload())
            ->assertCreated();

        $institutionB = Institucion::query()->where('ruc', '20609988777')->firstOrFail();
        $siteB = $institutionB->sedes()->firstOrFail();
        $yearB = AnioEscolar::query()->where('institucion_id', $institutionB->id)->firstOrFail();
        $directorB = User::query()->where('email', 'directora+b@colegio.demo')->firstOrFail();
        $directorB->personalInstitucional()->firstOrFail();
        $levelB = NivelEducativo::query()->create([
            'sede_id' => $siteB->id, 'codigo_modular' => '90009991', 'nombre' => 'Inicial',
            'tipo_calificacion' => 'literal', 'activo' => true,
        ]);
        $gradeB = Grado::query()->create([
            'nivel_id' => $levelB->id, 'codigo_siagie' => 'B-INI-3', 'nombre' => '3 Años', 'orden' => 1, 'edad_normativa' => 3,
        ]);
        $sectionB = Seccion::query()->create([
            'anio_escolar_id' => $yearB->id, 'grado_id' => $gradeB->id, 'nombre' => 'QA',
            'aforo_maximo' => 18, 'turno' => 'manana', 'activo' => true,
        ]);
        $studentB = Estudiante::query()->create([
            'institucion_id' => $institutionB->id,
            'codigo_estudiante_siagie' => 'TEST-79990031',
            'tipo_documento' => 'DNI',
            'numero_documento' => '79990031',
            'nombres' => 'Estudiante',
            'apellido_paterno' => 'Tenant',
            'apellido_materno' => 'B',
            'fecha_nacimiento' => '2019-05-10',
            'sexo' => 'F',
            'estado_general' => 'activo',
        ]);
        $enrollmentB = Matricula::query()->create([
            'codigo_matricula' => 'MAT-2027-B-QA', 'anio_escolar_id' => $yearB->id, 'estudiante_id' => $studentB->id,
            'seccion_id' => $sectionB->id, 'fecha_matricula' => '2027-01-03', 'tipo_matricula' => 'regular',
            'condicion' => 'ingreso_nuevo', 'estado' => 'matriculado', 'usuario_registro_id' => $directorB->id,
        ]);
        $conceptB = ConceptoCobro::query()->create([
            'institucion_id' => $institutionB->id, 'codigo_interno' => 'B-QA-ONLY', 'nombre' => 'TESORERIA-B-PRIVATE-QA',
            'tipo' => 'pension', 'monto_base' => '150.00', 'afecto_mora' => false, 'mora_diaria' => '0.00', 'activo' => true,
        ]);
        $communicationB = ComunicadoNoticia::query()->create([
            'institucion_id' => $institutionB->id, 'autor_id' => $directorB->id,
            'titulo' => 'COMUNICADO-B-PRIVATE-QA', 'contenido_html' => '<p>Solo para la institución B</p>',
            'permite_comentarios' => false, 'fijado' => false, 'fecha_publicacion' => now(),
        ]);
        $eventB = AgendaEventoIncidencia::query()->create([
            'matricula_id' => $enrollmentB->id, 'autor_id' => $directorB->id, 'tipo' => 'tarea',
            'titulo' => 'AGENDA-B-PRIVATE-QA', 'descripcion' => 'Solo para B', 'fecha_evento' => '2027-01-03',
            'requiere_firma_padre' => true,
        ]);
        $conversationB = ChatConversacion::query()->create([
            'anio_escolar_id' => $yearB->id, 'tipo' => 'docente_apoderado', 'seccion_id' => $sectionB->id,
            'estudiante_referencia_id' => $studentB->id, 'estado' => 'activa',
        ]);
        ChatParticipante::query()->create([
            'conversacion_id' => $conversationB->id, 'user_id' => $directorB->id, 'rol_en_chat' => 'docente', 'puede_escribir' => true,
        ]);
        $notificationB = NotificacionUsuario::query()->create([
            'institucion_id' => $institutionB->id, 'user_id' => $directorB->id, 'modulo' => 'social', 'tipo' => 'qa',
            'prioridad' => 'normal', 'titulo' => 'SECRETO-TENANT-B-QA', 'mensaje' => 'Solo visible para B',
            'url_accion' => '/social/comunicados', 'datos_json' => null,
        ]);
        $riskB = AlertaRiesgoEstudiantil::query()->create([
            'matricula_id' => $enrollmentB->id, 'tipo_riesgo' => 'academico', 'nivel_severidad' => 'alto',
            'puntaje_riesgo' => 78, 'factores_detectados_json' => ['qa' => true], 'origen_deteccion' => 'regla_sistema',
            'estado_atencion' => 'pendiente', 'responsable_atencion_id' => $directorB->id,
        ]);
        $auditIdB = DB::table('auditoria_sistema')->insertGetId([
            'institucion_id' => $institutionB->id, 'user_id' => $directorB->id, 'accion' => 'TENANT_B_PRIVATE_QA',
            'tabla_afectada' => 'alertas_riesgo_estudiantil', 'registro_id' => $riskB->id,
            'valores_anteriores_json' => null, 'valores_nuevos_json' => json_encode(['qa' => true], JSON_THROW_ON_ERROR),
            'ip_address' => '127.0.0.1', 'user_agent' => 'FeatureTest', 'created_at' => now(),
        ]);

        $this->subscription('enterprise');
        $this->actingAs($this->director);
        $this->get('/notificaciones')->assertDontSee('SECRETO-TENANT-B-QA');
        $this->getJson("/notificaciones/{$notificationB->id}")->assertNotFound();
        $this->get('/administracion/personal')->assertDontSee('Director de prueba B');
        $this->get('/administracion/estudiantes')->assertDontSee('79990031');
        $this->get('/administracion/matriculas')->assertDontSee('MAT-2027-B-QA');
        $this->get('/tesoreria/conceptos')->assertDontSee('TESORERIA-B-PRIVATE-QA');
        $this->get('/social/comunicados')->assertDontSee('COMUNICADO-B-PRIVATE-QA');
        $this->get('/social/agenda')->assertDontSee('AGENDA-B-PRIVATE-QA');
        $this->get('/social/chat')->assertDontSee('Estudiante Tenant B');
        $this->get('/institucional/auditoria')->assertDontSee('TENANT_B_PRIVATE_QA');
        $this->get('/academica/alertas-riesgo')->assertDontSee('Estudiante Tenant B');
        $this->patchJson("/academica/alertas-riesgo/{$riskB->id}", [
            'estado_atencion' => 'en_seguimiento', 'responsable_atencion_id' => $this->director->id,
        ])->assertNotFound();
        $this->getJson("/institucional/auditoria/{$auditIdB}")->assertNotFound();
    }
}
