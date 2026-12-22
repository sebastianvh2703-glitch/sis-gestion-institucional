<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\PasswordRecoveryService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function store(
        ResetPasswordRequest $request,
        PasswordRecoveryService $passwordRecovery,
    ): JsonResponse|RedirectResponse {
        $status = $passwordRecovery->reset($request->validated());

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'El enlace de recuperación no es válido o ha expirado. Solicita uno nuevo.',
            ]);
        }

        if ($request->expectsJson()) {
            return JsonApiResponse::success(
                'Contraseña actualizada',
                'Ya puedes iniciar sesión con tu nueva contraseña.',
                ['redirect' => route('login')],
            );
        }

        return redirect()->route('login')->with('notify', [
            'status' => 'success',
            'title' => 'Contraseña actualizada',
            'text' => 'Ya puedes iniciar sesión con tu nueva contraseña.',
        ]);
    }
}
