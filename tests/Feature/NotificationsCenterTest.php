<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Models\AgendaEventoIncidencia;
use App\Models\ChatConversacion;
use App\Models\ChatMensaje;
use App\Models\NotificacionUsuario;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Queue;

class NotificationsCenterTest extends DemoFeatureTestCase
{
    public function test_summary_and_full_list_are_scoped_to_user_and_active_institution(): void
    {
        $own = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
            'modulo' => 'qa', 'tipo' => 'resumen', 'prioridad' => 'normal', 'titulo' => 'Visible',
            'mensaje' => 'Aviso de prueba', 'url_accion' => '/dashboard',
        ]);
        $otherUser = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->teacher->id,
            'modulo' => 'qa', 'tipo' => 'resumen', 'prioridad' => 'normal', 'titulo' => 'Otro usuario', 'mensaje' => 'Privado',
        ]);
        $otherTenant = NotificacionUsuario::query()->create([
            'institucion_id' => null, 'user_id' => $this->director->id,
            'modulo' => 'qa', 'tipo' => 'resumen', 'prioridad' => 'normal', 'titulo' => 'Fuera de institución', 'mensaje' => 'Privado',
        ]);

        $summary = $this->actingAs($this->director)->getJson('/notificaciones/resumen');
        $ids = collect($summary->json('data.items'))->pluck('id')->all();
        $this->assertContains($own->id, $ids);
        $this->assertNotContains($otherUser->id, $ids);
        $this->assertNotContains($otherTenant->id, $ids);
        $this->actingAs($this->director)->get('/notificaciones')->assertOk()->assertSee('Notificaciones');
    }

    public function test_user_cannot_read_or_mark_another_users_notification(): void
    {
        $foreign = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->teacher->id,
            'modulo' => 'qa', 'tipo' => 'privada', 'prioridad' => 'normal', 'titulo' => 'Privada', 'mensaje' => 'Solo docente',
        ]);

        $this->actingAs($this->director)->getJson("/notificaciones/{$foreign->id}")->assertNotFound();
        $this->actingAs($this->director)->patchJson("/notificaciones/{$foreign->id}/leer")->assertNotFound();
        $this->assertNull($foreign->fresh()->leida_at);
    }

    public function test_individual_and_bulk_read_actions_update_only_the_authenticated_users_rows(): void
    {
        $first = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
            'modulo' => 'qa', 'tipo' => 'lectura', 'prioridad' => 'normal', 'titulo' => 'Una', 'mensaje' => 'Primera',
        ]);
        $second = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
            'modulo' => 'qa', 'tipo' => 'lectura', 'prioridad' => 'normal', 'titulo' => 'Dos', 'mensaje' => 'Segunda',
        ]);
        $foreign = NotificacionUsuario::query()->create([
            'institucion_id' => $this->institution->id, 'user_id' => $this->teacher->id,
            'modulo' => 'qa', 'tipo' => 'lectura', 'prioridad' => 'normal', 'titulo' => 'Ajena', 'mensaje' => 'No modificar',
        ]);

        $this->actingAs($this->director)->patchJson("/notificaciones/{$first->id}/leer")->assertOk();
        $this->assertNotNull($first->fresh()->leida_at);
        $this->actingAs($this->director)->postJson('/notificaciones/leer-todas')->assertOk();
        $this->assertNotNull($second->fresh()->leida_at);
        $this->assertNull($foreign->fresh()->leida_at);
    }

    public function test_push_subscription_can_be_registered_deactivated_and_test_push_is_queued(): void
    {
        Queue::fake();
        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/aulacore-test-device',
            'keys' => ['p256dh' => 'dGVzdC1wdWJsaWMta2V5', 'auth' => 'dGVzdC1hdXRoLWtleQ'],
            'content_encoding' => 'aes128gcm', 'dispositivo_tipo' => 'desktop',
        ];

        $this->actingAs($this->director)->postJson('/notificaciones/push/suscribir', $payload)->assertCreated();
        $subscription = PushSubscription::query()->where('user_id', $this->director->id)->firstOrFail();
        $this->assertSame(hash('sha256', $payload['endpoint']), $subscription->endpoint_hash);
        $this->postJson('/notificaciones/prueba')->assertCreated();
        Queue::assertPushed(SendNotificationPush::class);
        $this->deleteJson('/notificaciones/push/desuscribir', ['endpoint' => $payload['endpoint']])->assertOk();
        $this->assertFalse($subscription->fresh()->activo);
    }

    public function test_inactive_push_endpoint_can_be_reassigned_but_active_endpoint_returns_conflict(): void
    {
        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/shared-device-qa',
            'keys' => ['p256dh' => 'dGVzdC1wdWJsaWMta2V5', 'auth' => 'dGVzdC1hdXRoLWtleQ'],
            'content_encoding' => 'aes128gcm', 'dispositivo_tipo' => 'desktop',
        ];
        $this->actingAs($this->director)->postJson('/notificaciones/push/suscribir', $payload)->assertCreated();
        $subscription = PushSubscription::query()->where('endpoint_hash', hash('sha256', $payload['endpoint']))->firstOrFail();
        $this->actingAs($this->teacher)->postJson('/notificaciones/push/suscribir', $payload)->assertStatus(409);

        $subscription->update(['activo' => false]);
        $this->actingAs($this->teacher)->postJson('/notificaciones/push/suscribir', $payload)->assertCreated();
        $this->assertSame($this->teacher->id, $subscription->fresh()->user_id);
        $this->assertTrue($subscription->fresh()->activo);
    }

    public function test_superadmin_can_use_notifications_without_an_institutional_staff_profile(): void
    {
        $this->assertNull($this->superAdmin->personalInstitucional);
        NotificacionUsuario::query()->create([
            'institucion_id' => null, 'user_id' => $this->superAdmin->id,
            'modulo' => 'saas', 'tipo' => 'plataforma', 'prioridad' => 'normal',
            'titulo' => 'Aviso de plataforma', 'mensaje' => 'Prueba de alcance global.',
        ]);

        $this->actingAs($this->superAdmin)->getJson('/notificaciones/resumen')->assertOk()
            ->assertJsonFragment(['titulo' => 'Aviso de plataforma']);
        $this->actingAs($this->superAdmin)->get('/notificaciones/preferencias')->assertOk();
    }

    public function test_agenda_and_communication_events_notify_linked_guardian(): void
    {
        $enrollment = $this->enrollmentForLevel('Inicial');
        $linkedGuardianUserId = $enrollment->estudiante->apoderados()->value('user_id');
        $this->actingAs($this->director)->postJson('/social/agenda', [
            'matricula_id' => $enrollment->id, 'tipo' => 'tarea', 'titulo' => 'Lectura en familia',
            'descripcion' => 'Compartir un cuento breve en casa.', 'fecha_evento' => '2026-12-16',
            'requiere_firma_padre' => true,
        ])->assertCreated();
        $this->assertDatabaseHas('notificaciones_usuario', [
            'institucion_id' => $this->institution->id, 'user_id' => $linkedGuardianUserId, 'tipo' => 'nuevo_evento',
        ]);

        $this->actingAs($this->director)->postJson('/social/comunicados', [
            'titulo' => 'Aviso para Inicial', 'contenido_html' => '<p>Reunión informativa.</p>',
            'nivel_id' => $enrollment->seccion->grado->nivel_id,
        ])->assertCreated();
        $this->assertDatabaseHas('notificaciones_usuario', [
            'institucion_id' => $this->institution->id, 'user_id' => $linkedGuardianUserId, 'tipo' => 'nuevo_comunicado',
        ]);
    }

    public function test_chat_event_notifies_participant_and_director_for_moderation_alert(): void
    {
        $conversation = ChatConversacion::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('estado', 'activa')->whereHas('participantes', fn ($query) => $query->where('user_id', $this->teacher->id))
            ->firstOrFail();

        $this->actingAs($this->teacher)->postJson("/social/chat/{$conversation->id}/mensajes", [
            'contenido' => 'Te voy a golpear después de clases.',
        ])->assertCreated();

        $this->assertDatabaseHas('notificaciones_usuario', [
            'institucion_id' => $this->institution->id, 'user_id' => $this->director->id,
            'tipo' => 'mensaje_para_revision', 'prioridad' => 'alta',
        ]);
        $this->assertDatabaseMissing('notificaciones_usuario', [
            'institucion_id' => $this->institution->id, 'user_id' => $this->guardianUser->id,
            'tipo' => 'mensaje_para_revision',
        ]);
        $this->assertDatabaseHas('notificaciones_usuario', [
            'institucion_id' => $this->institution->id, 'user_id' => $this->guardianUser->id,
            'tipo' => 'nuevo_mensaje',
        ]);
    }

    public function test_family_can_start_an_allowed_conversation_and_reuses_an_exact_active_thread(): void
    {
        $payload = ['recipient_user_id' => $this->director->id];
        $first = $this->actingAs($this->guardianUser)->postJson('/social/chat', $payload)->assertCreated();
        $conversationId = (int) $first->json('data.id');
        $this->assertDatabaseHas('chat_conversaciones', [
            'id' => $conversationId, 'tipo' => 'administracion_apoderado', 'estado' => 'activa',
        ]);
        $this->assertSame(2, \App\Models\ChatParticipante::query()->where('conversacion_id', $conversationId)->count());

        $second = $this->postJson('/social/chat', $payload)->assertCreated();
        $this->assertSame($conversationId, (int) $second->json('data.id'));
        $this->assertSame(1, ChatConversacion::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('tipo', 'administracion_apoderado')->whereNull('estudiante_referencia_id')
            ->whereHas('participantes', fn ($query) => $query->where('user_id', $this->guardianUser->id))
            ->whereHas('participantes', fn ($query) => $query->where('user_id', $this->director->id))->count());
    }

    public function test_chat_history_returns_the_latest_250_messages(): void
    {
        $conversation = ChatConversacion::query()->where('anio_escolar_id', $this->schoolYear->id)
            ->where('estado', 'activa')->whereHas('participantes', fn ($query) => $query->where('user_id', $this->teacher->id))
            ->firstOrFail();
        ChatMensaje::query()->where('conversacion_id', $conversation->id)->forceDelete();
        $ids = [];
        for ($index = 1; $index <= 255; $index++) {
            $ids[] = (int) ChatMensaje::query()->create([
                'conversacion_id' => $conversation->id, 'remitente_id' => $this->teacher->id,
                'tipo_mensaje' => 'texto', 'contenido' => 'Mensaje QA '.$index, 'leido' => false,
            ])->id;
        }

        $response = $this->actingAs($this->teacher)->getJson('/social/chat/'.$conversation->id.'/mensajes')->assertOk();
        $this->assertSame(250, count($response->json('data')));
        $this->assertSame($ids[5], (int) $response->json('data.0.id'));
        $this->assertSame($ids[254], (int) $response->json('data.249.id'));
    }
}
