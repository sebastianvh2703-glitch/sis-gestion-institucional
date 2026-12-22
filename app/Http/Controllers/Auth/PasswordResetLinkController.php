<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest;
use App\Services\Auth\PasswordRecoveryService;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(
        SendPasswordResetLinkRequest $request,
        PasswordRecoveryService $passwordRecovery,
    ): JsonResponse|RedirectResponse {
        $passwordRecovery->sendResetLink((string) $request->validated('email'));
        $message = 'Si el correo está asociado a una cuenta activa, recibirás instrucciones para restablecer tu contraseña.';

        if ($request->expectsJson()) {
            return JsonApiResponse::success('Revisa tu correo', $message);
        }

        return back()->with('status', $message);
    }
}
