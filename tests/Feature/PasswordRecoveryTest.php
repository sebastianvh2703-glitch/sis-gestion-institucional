<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedPasswordResetLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

final class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_account_receives_a_queued_password_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'activo@aulacore.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('status', 'Si el correo está asociado a una cuenta activa, recibirás instrucciones para restablecer tu contraseña.');

        Notification::assertSentTo($user, QueuedPasswordResetLink::class, function (QueuedPasswordResetLink $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            $this->assertSame(
                '/restablecer-contrasena/'.$notification->token,
                parse_url($mail->actionUrl, PHP_URL_PATH),
            );
            $this->assertContains('Este enlace vence en 60 minutos.', $mail->outroLines);

            return $mail->subject === 'Restablece tu contraseña de AulaCore';
        });
    }

    public function test_unknown_and_inactive_accounts_receive_the_same_neutral_response_without_notification(): void
    {
        Notification::fake();
        $inactive = User::factory()->create([
            'email' => 'inactivo@aulacore.test',
            'estado' => 'inactivo',
        ]);
        $neutralMessage = 'Si el correo está asociado a una cuenta activa, recibirás instrucciones para restablecer tu contraseña.';

        $this->post(route('password.email'), ['email' => 'desconocido@aulacore.test'])
            ->assertRedirect()
            ->assertSessionHas('status', $neutralMessage);
        $this->post(route('password.email'), ['email' => $inactive->email])
            ->assertRedirect()
            ->assertSessionHas('status', $neutralMessage);

        Notification::assertNothingSent();
    }

    public function test_valid_token_resets_password_audits_event_and_allows_login(): void
    {
        $user = User::factory()->create([
            'email' => 'persona@aulacore.test',
            'password' => 'ClaveAnterior2026',
            'remember_token' => 'remember-token-anterior',
        ]);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaClave2027',
            'password_confirmation' => 'NuevaClave2027',
        ])->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue(Hash::check('NuevaClave2027', $user->password));
        $this->assertNotSame('remember-token-anterior', $user->remember_token);
        $this->assertDatabaseHas('auditoria_sistema', [
            'institucion_id' => null,
            'user_id' => $user->id,
            'accion' => 'RECUPERACION_CONTRASENA',
            'tabla_afectada' => 'users',
            'registro_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

        $this->post(route('login.store'), [
            'identifier' => $user->email,
            'password' => 'NuevaClave2027',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_account_cannot_reset_password_and_keeps_its_valid_token(): void
    {
        $user = User::factory()->create([
            'email' => 'inactivo@aulacore.test',
            'password' => 'ClaveAnterior2026',
            'remember_token' => 'remember-token-anterior',
        ]);
        $token = Password::createToken($user);
        $user->update(['estado' => 'inactivo']);

        $this->postJson(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NuevaClave2027',
            'password_confirmation' => 'NuevaClave2027',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $user->refresh();
        $this->assertTrue(Hash::check('ClaveAnterior2026', $user->password));
        $this->assertSame('remember-token-anterior', $user->remember_token);
        $this->assertDatabaseMissing('auditoria_sistema', [
            'user_id' => $user->id,
            'accion' => 'RECUPERACION_CONTRASENA',
        ]);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_invalid_reset_token_is_rejected_with_validation_error(): void
    {
        $user = User::factory()->create(['email' => 'persona@aulacore.test']);

        $this->postJson(route('password.update'), [
            'token' => 'token-invalido',
            'email' => $user->email,
            'password' => 'NuevaClave2027',
            'password_confirmation' => 'NuevaClave2027',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_weak_password_is_rejected_with_validation_error(): void
    {
        $user = User::factory()->create(['email' => 'persona@aulacore.test']);

        $this->postJson(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'debil',
            'password_confirmation' => 'debil',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }
}
