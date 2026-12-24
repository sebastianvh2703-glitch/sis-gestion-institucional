<x-access-layout
    :page-title="'Recuperar contraseña · '.config('app.name', 'AulaCore')"
    eyebrow="RECUPERACIÓN DE ACCESO"
    heading="¿Olvidaste tu contraseña?"
    description="Ingresa tu correo y te enviaremos instrucciones para restablecerla."
>
    @if($errors->any())
        <div class="login-error" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first('email') }}</span>
        </div>
    @endif
    <div class="login-assurance auth-assurance auth-feedback" role="status" data-password-recovery-feedback @if(! session('status')) hidden @endif>
        <span class="assurance-icon"><i class="fa-solid fa-envelope-circle-check" aria-hidden="true"></i></span>
        <p>{{ session('status', '') }}</p>
    </div>

    <form method="POST" action="{{ route('password.email') }}" class="login-form auth-form" data-password-recovery-form>
        @csrf
        <div class="auth-field">
            <label class="form-label" for="email">Correo electrónico</label>
            <div class="login-input-wrap @error('email') has-error @enderror">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nombre@institucion.edu.pe" required autofocus>
            </div>
            @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <button class="btn login-submit" type="submit">
            <span>Enviar instrucciones</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </button>
    </form>

    <div class="login-assurance auth-assurance">
        <span class="assurance-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
        <p>Por seguridad, no confirmaremos si el correo está asociado a una cuenta activa.</p>
    </div>
    <p class="auth-back-link"><a class="help-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1" aria-hidden="true"></i> Volver a iniciar sesión</a></p>
</x-access-layout>
