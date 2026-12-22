<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Str;

class NonFunctionalHardeningTest extends DemoFeatureTestCase
{
    public function test_security_headers_are_present_and_hsts_is_only_sent_over_https(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));

        $login = $this->get('/login');
        $login
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()')
            ->assertHeaderMissing('Strict-Transport-Security');
        $policy = (string) $login->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("'nonce-", $policy);
        $this->assertStringContainsString("script-src-attr 'none'", $policy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
        $this->assertMatchesRegularExpression('/<script nonce="[A-Za-z0-9+\/=]+">/', $login->getContent());

        $dashboard = $this->actingAs($this->director)->get('/dashboard')->assertOk();
        $this->assertMatchesRegularExpression('/<script nonce="[A-Za-z0-9+\/=]+">/', $dashboard->getContent());

        $this->app['auth']->forgetGuards();
        $this->withServerVariables(['HTTPS' => 'on'])->get('https://aulacore.test/up')
            ->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    public function test_login_is_rate_limited_per_identifier_and_ip(): void
    {
        $identifier = 'rate-limit-'.Str::uuid().'@example.test';

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['identifier' => $identifier, 'password' => 'incorrecta'])
                ->assertStatus(302);
        }

        $this->post('/login', ['identifier' => $identifier, 'password' => 'incorrecta'])
            ->assertTooManyRequests();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', ['identifier' => '71234567', 'password' => 'incorrecta'])
                ->assertStatus(302);
        }

        $this->post('/login', ['identifier' => '71234567', 'password' => 'incorrecta'])
            ->assertTooManyRequests();
    }

    public function test_push_and_risk_scan_endpoints_have_separate_rate_limits(): void
    {
        $this->actingAs($this->director);

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->postJson('/notificaciones/push/suscribir', [])->assertUnprocessable();
        }
        $this->postJson('/notificaciones/push/suscribir', [])->assertTooManyRequests();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/notificaciones/prueba', [])->assertUnprocessable();
        }
        $this->postJson('/notificaciones/prueba', [])->assertTooManyRequests();

        $this->subscription('enterprise');
        $this->postJson('/academica/alertas-riesgo/escaneo', [])->assertOk();
        $this->postJson('/academica/alertas-riesgo/escaneo', [])->assertOk();
        $this->postJson('/academica/alertas-riesgo/escaneo', [])->assertTooManyRequests();
    }

    public function test_json_exceptions_do_not_leak_paths_or_stack_traces_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);

        $response = $this->getJson('/ruta-privada-que-no-existe-qa');

        $response->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('trace');

        $body = $response->getContent();
        $this->assertIsString($body);
        $this->assertStringNotContainsString(base_path(), $body);
        $this->assertStringNotContainsString('NotFoundHttpException', $body);
        $this->assertStringNotContainsString('vendor\\', $body);
    }

    public function test_main_listings_render_with_lazy_loading_protection_enabled(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertTrue(User::preventsLazyLoading());

        $this->actingAs($this->director)
            ->get('/dashboard')->assertOk();
        $this->get('/notificaciones')->assertOk();
        $this->getJson('/notificaciones/resumen')->assertOk();
        $this->get('/institucional/configuracion')->assertOk();
        $this->get('/institucional/sedes')->assertOk();
        $this->get('/institucional/anios-escolares')->assertOk();
        $this->get('/institucional/roles')->assertOk();
        $this->get('/administracion/personal')->assertOk();
        $this->get('/academica/estructura')->assertOk();
        $this->get('/academica/secciones')->assertOk();
        $this->get('/academica/curriculo')->assertOk();
        $this->get('/administracion/estudiantes')->assertOk();
        $this->get('/administracion/matriculas')->assertOk();
        $this->get('/academica/evaluacion/criterios')->assertOk();
        $this->get('/academica/calificaciones')->assertOk();
        $this->get('/academica/asistencias')->assertOk();
        $this->get('/tesoreria/conceptos')->assertOk();
        $this->get('/tesoreria/caja')->assertOk();
        $this->get('/tesoreria/movimientos')->assertOk();
        $this->get('/social/comunicados')->assertOk();
        $this->get('/social/agenda')->assertOk();
        $this->get('/social/chat')->assertOk();
        $this->get('/institucional/auditoria?fecha_desde=2026-12-01&fecha_hasta=2026-12-18')->assertOk();
        $this->subscription('enterprise');
        $this->get('/academica/alertas-riesgo')->assertOk();

        $superAdmin = User::query()->where('email', 'superadmin@sistema.pe')->firstOrFail();
        $this->actingAs($superAdmin)->withSession(['institucion_activa_id' => $this->institution->id]);
        $this->get('/saas/instituciones')->assertOk();
        $this->get('/saas/planes')->assertOk();
    }
}
