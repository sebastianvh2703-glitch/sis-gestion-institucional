<x-access-layout
    :page-title="'Iniciar sesión · '.config('app.name', 'AulaCore')"
    eyebrow="QUÉ BUENO TENERTE DE VUELTA"
    heading="Inicia sesión"
    description="Ingresa con tu correo institucional o número de documento."
>
    @if($errors->any())
        <div class="login-error" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first('identifier') ?: $errors->first('password') }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="login-form auth-form" data-auth-login>
        @csrf
        <div class="auth-field">
            <label class="form-label" for="identifier">Correo o número de documento</label>
            <div class="login-input-wrap @error('identifier') has-error @enderror">
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" placeholder="nombre@institucion.edu.pe" required autofocus>
            </div>
            @error('identifier')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="auth-field">
            <div class="password-label-row">
                <label class="form-label" for="password">Contraseña</label>
                <span class="field-note">Acceso protegido</span>
            </div>
            <div class="login-input-wrap @error('password') has-error @enderror">
                <i class="fa-solid fa-key" aria-hidden="true"></i>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Escribe tu contraseña" required>
                <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
            </div>
            @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>

        <div class="login-options">
            <label class="remember-control">
                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                <span class="custom-check"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                <span>Recordarme en este dispositivo</span>
            </label>
            <a class="help-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
        </div>

        <button class="btn login-submit" type="submit" data-auth-submit>
            <span data-submit-label>Entrar a mi espacio</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true" data-submit-icon></i>
        </button>
    </form>

    <div class="login-assurance auth-assurance">
        <span class="assurance-icon"><i class="fa-solid fa-fingerprint" aria-hidden="true"></i></span>
        <p>Tu acceso está protegido con verificación segura y sesión cifrada.</p>
    </div>
</x-access-layout>
