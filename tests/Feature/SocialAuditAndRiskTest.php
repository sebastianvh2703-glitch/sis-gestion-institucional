<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AgendaEventoIncidencia;
use App\Models\AlertaRiesgoEstudiantil;
use App\Models\ChatConversacion;
use App\Models\ComunicadoNoticia;
use App\Models\Asistencia;
use App\Models\NotificacionUsuario;

class SocialAuditAndRiskTest extends DemoFeatureTestCase
{
    public function test_communication_html_is_sanitized_before_storage(): void
    {
        $this->actingAs($this->director);
        $this->postJson('/social/comunicados', [
            'titulo' => 'Aviso de seguridad', 'contenido_html' => '<p>Información escolar</p><script>alert(1)</script><img src=x onerror=alert(2)>',
        ])->assertCreated();
        $communication = ComunicadoNoticia::query()->where('institucion_id', $this->institution->id)->where('titulo', 'Aviso de seguridad')->firstOrFail();
        $this->assertStringNotContainsString('<script', strtolower($communication->contenido_html));
        $this->assertStringNotContainsString('onerror', strtolower($communication->contenido_html));
        $this->assertStringContainsString('<p>', $communication->contenido_html);
    }

    public function test_communication_sanitizer_preserves_utf8_accents(): void
    {
        $this->actingAs($this->director);
        $this->postJson('/social/comunicados', [
            'titulo' => 'Reunión de evaluación',
            'contenido_html' => '<p>Información académica para niños y apoderados.</p>',
        ])->assertCreated();

        $communication = ComunicadoNoticia::query()->where('institucion_id', $this->institution->id)
            ->where('titulo', 'Reunión de evaluación')->firstOrFail();

        $this->assertSame('<p>Información académica para niños y apoderados.</p>', $communication->contenido_html);
    }

    public function test_linked_guardian_can_sign_agenda_event(): void
    {
        $event = AgendaEventoIncidencia::query()->whereHas('matricula.estudiante.apoderados', fn ($query) => $query->whereKey($this->guardian->id))
            ->whereNull('fecha_firma_lectura')->firstOrFail();
        $this->actingAs($this->guardianUser)->postJson("/social/agenda/{$event->id}/firmar")->assertOk();
        $this->assertDatabaseHas('agenda_eventos_incidencias', [
            'id' => $event->id, 'firmado_por_apoderado_id' => $this->guardian->id,
        ]);
        $this->assertNotNull($event->fresh()->fecha_firma_lectura);
    }

    public function test_sensitive_chat_is_flagged_and_director_blocking_is_audited(): void
    {
        $conversation = ChatConversacion::query()->where('anio_escolar_id', $this->schoolYear->id)->where('estado', 'activa')->firstOrFail();
        $this->actingAs($this->teacher)->postJson("/social/chat/{$conversation->id}/mensajes", [
            'contenido' => 'Te voy a golpear después de clases.',
        ])->assertCreated();
        $this->assertDatabaseHas('chat_mensajes', [
            'conversacion_id' => $conversation->id, 'flag_auditoria_alerta' => true,
        ]);

        $this->actingAs($this->director)->postJson("/social/chat/{$conversation->id}/bloquear")->assertOk();
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => $this->institution->id, 'accion' => 'BLOQUEO_CONVERSACION_CHAT',
            'tabla_afectada' => 'chat_conversaciones', 'registro_id' => $conversation->id,
        ]);
        $this->actingAs($this->teacher)->postJson("/social/chat/{$conversation->id}/mensajes", [
            'contenido' => 'Mensaje posterior al bloqueo.',
        ])->assertForbidden();
    }

    public function test_enterprise_risk_scan_creates_alerts_and_tracks_the_lifecycle(): void
    {
        $this->subscription('enterprise');
        AlertaRiesgoEstudiantil::query()->where('origen_deteccion', 'regla_sistema')->delete();
        $this->actingAs($this->director)->postJson('/academica/alertas-riesgo/escaneo')->assertOk();
        $alert = AlertaRiesgoEstudiantil::query()->whereHas('matricula', fn ($query) => $query->where('anio_escolar_id', $this->schoolYear->id))
            ->where('origen_deteccion', 'regla_sistema')->where('estado_atencion', 'pendiente')->firstOrFail();
        $this->assertDatabaseHas('alertas_riesgo_estudiantil', [
            'id' => $alert->id, 'origen_deteccion' => 'regla_sistema', 'estado_atencion' => 'pendiente',
        ]);

        $this->patchJson("/academica/alertas-riesgo/{$alert->id}", ['estado_atencion' => 'en_seguimiento'])->assertOk();
        $this->assertDatabaseHas('alertas_riesgo_estudiantil', ['id' => $alert->id, 'estado_atencion' => 'en_seguimiento']);
        $this->patchJson("/academica/alertas-riesgo/{$alert->id}", ['estado_atencion' => 'resuelto'])->assertOk();
        $this->assertDatabaseHas('alertas_riesgo_estudiantil', ['id' => $alert->id, 'estado_atencion' => 'resuelto']);
    }

    public function test_risk_responsibles_exclude_family_and_student_accounts(): void
    {
        $this->subscription('enterprise');
        $enrollment = $this->enrollmentForLevel('Primaria');
        $alert = AlertaRiesgoEstudiantil::query()->firstOrCreate([
            'matricula_id' => $enrollment->id, 'tipo_riesgo' => 'academico', 'origen_deteccion' => 'regla_sistema',
        ], [
            'nivel_severidad' => 'medio', 'puntaje_riesgo' => 55, 'factores_detectados_json' => [], 'estado_atencion' => 'pendiente',
        ]);
        $alert->update(['estado_atencion' => 'pendiente', 'responsable_atencion_id' => null]);
        $student = \App\Models\User::query()->where('email', 'estudiante.luciana@innova-ebr.demo')->firstOrFail();
        $this->actingAs($this->director)->get('/academica/alertas-riesgo')->assertOk()
            ->assertDontSee('value="'.$this->guardianUser->id.'"', false)
            ->assertDontSee('value="'.$student->id.'"', false)
            ->assertSee('value="'.$this->director->id.'"', false);

        $this->patchJson('/academica/alertas-riesgo/'.$alert->id, [
            'estado_atencion' => 'en_seguimiento', 'responsable_atencion_id' => $this->guardianUser->id,
        ])->assertUnprocessable();
        $this->assertNull($alert->fresh()->responsable_atencion_id);
    }

    public function test_risk_scan_sends_one_summary_and_auto_resolves_rules_that_no_longer_match(): void
    {
        $this->subscription('enterprise');
        $enrollment = $this->enrollmentForLevel('Inicial');
        AlertaRiesgoEstudiantil::query()->where('origen_deteccion', 'regla_sistema')->delete();
        NotificacionUsuario::query()->where('tipo', 'resumen_alertas_prioritarias')->delete();
        Asistencia::query()->where('matricula_id', $enrollment->id)->delete();

        $resolved = AlertaRiesgoEstudiantil::query()->create([
            'matricula_id' => $enrollment->id, 'tipo_riesgo' => 'asistencia', 'nivel_severidad' => 'alto',
            'puntaje_riesgo' => 80, 'factores_detectados_json' => ['faltas_injustificadas' => 5],
            'origen_deteccion' => 'regla_sistema', 'estado_atencion' => 'en_seguimiento',
        ]);
        $this->actingAs($this->director)->postJson('/academica/alertas-riesgo/escaneo')->assertOk();
        $resolved->refresh();
        $this->assertSame('resuelto', $resolved->estado_atencion);
        $this->assertArrayHasKey('cierre_automatico', $resolved->factores_detectados_json);
        $this->assertArrayHasKey('resuelto_en', $resolved->factores_detectados_json['cierre_automatico']);
        $this->assertSame(1, NotificacionUsuario::query()->where('tipo', 'resumen_alertas_prioritarias')
            ->where('user_id', $this->director->id)->count());
        $coordinator = \App\Models\User::query()->where('email', 'coordinacion@innova-ebr.demo')->firstOrFail();
        $this->assertSame(1, NotificacionUsuario::query()->where('tipo', 'resumen_alertas_prioritarias')
            ->where('user_id', $coordinator->id)->count());
    }
}
