<x-access-layout
    :page-title="'Restablecer contraseña · '.config('app.name', 'AulaCore')"
    eyebrow="RECUPERACIÓN DE ACCESO"
    heading="Crea una nueva contraseña"
    description="Debe tener al menos 8 caracteres, mayúscula, minúscula y número."
>
    @if($errors->any())
        <div class="login-error" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first('email') ?: $errors->first('password') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="login-form auth-form" data-password-recovery-form data-redirect-url="{{ route('login') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="auth-field">
            <label class="form-label" for="email">Correo electrónico</label>
            <div class="login-input-wrap @error('email') has-error @enderror">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="auth-field">
            <label class="form-label" for="password">Nueva contraseña</label>
            <div class="login-input-wrap @error('password') has-error @enderror">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="auth-field">
            <label class="form-label" for="password_confirmation">Confirma la nueva contraseña</label>
            <div class="login-input-wrap">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
            </div>
        </div>
        <button class="btn login-submit" type="submit">
            <span>Guardar nueva contraseña</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </button>
    </form>
    <p class="auth-back-link"><a class="help-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Volver a iniciar sesión</a></p>
</x-access-layout>
