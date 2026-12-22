<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PasswordRecoveryService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function sendResetLink(string $email): void
    {
        $user = User::query()->where('email', $email)->where('estado', 'activo')->first();

        if ($user === null) {
            return;
        }

        Password::broker()->sendResetLink(['email' => $user->email]);
    }

    /** @param array{email: string, password: string, password_confirmation: string, token: string} $credentials */
    public function reset(array $credentials): string
    {
        return DB::transaction(function () use ($credentials): string {
            return Password::broker()->reset($credentials, function (User $user) use ($credentials): void {
                if ($user->estado !== 'activo') {
                    throw ValidationException::withMessages([
                        'email' => 'No es posible restablecer la contraseña de una cuenta inactiva.',
                    ]);
                }

                $user->password = $credentials['password'];
                $user->remember_token = Str::random(60);
                $user->save();

                $this->auditLogger->log(
                    $user->institucion_id === null ? null : (int) $user->institucion_id,
                    (int) $user->id,
                    'RECUPERACION_CONTRASENA',
                    'users',
                    (int) $user->id,
                    null,
                    ['password_reset' => true],
                );
            });
        });
    }
}
