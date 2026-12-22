<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Services\Audit\AuditLogger;
use App\Support\JsonApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class AccountSecurityController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.security');
    }

    public function update(UpdatePasswordRequest $request, AuditLogger $audit): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $user->password = $request->validated('password');
        $user->save();
        $request->session()->regenerate();
        $audit->log($user->institucion_id === null ? null : (int) $user->institucion_id, (int) $user->id,
            'CAMBIO_CONTRASENA', 'users', (int) $user->id, null, ['password_updated' => true]);

        if ($request->expectsJson()) {
            return JsonApiResponse::success('Contraseña actualizada', 'Tu sesión se renovó con la nueva contraseña.');
        }

        return redirect()->route('account.security.index')->with('notify', [
            'status' => 'success', 'title' => 'Contraseña actualizada', 'text' => 'Tu sesión se renovó con la nueva contraseña.',
        ]);
    }
}
