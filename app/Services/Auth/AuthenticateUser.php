<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Auth;

class AuthenticateUser
{
    public function execute(LoginRequest $request): bool
    {
        $identifier = trim((string) $request->validated('identifier'));
        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'numero_documento';
        $value = $field === 'email' ? mb_strtolower($identifier) : $identifier;

        if (! Auth::attempt([$field => $value, 'password' => $request->validated('password')], $request->boolean('remember'))) {
            return false;
        }

        if (Auth::user()?->estado !== 'activo') {
            Auth::logout();

            return false;
        }

        return true;
    }
}
