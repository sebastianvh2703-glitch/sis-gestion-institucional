<!doctype html>
<html lang="es" data-bs-theme="light" data-palette="indigo">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Restablecer contraseña · {{ config('app.name', 'AulaCore') }}</title>
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (() => {
            const root = document.documentElement;
            const themes = ['light', 'dark'];
            const palettes = ['indigo', 'emerald', 'ocean', 'amber', 'slate'];
            try {
                const theme = localStorage.getItem('theme');
                const palette = localStorage.getItem('palette');
                root.dataset.bsTheme = themes.includes(theme) ? theme : 'light';
                root.dataset.palette = palettes.includes(palette) ? palette : 'indigo';
            } catch {
                root.dataset.bsTheme = 'light';
                root.dataset.palette = 'indigo';
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-story" aria-label="Presentación del sistema">
            <a href="{{ route('login') }}" class="brand-lockup login-brand">
                <span class="brand-mark"><i class="fa-solid fa-book-open"></i></span>
                <span class="brand-copy"><strong>{{ config('app.name', 'AulaCore') }}</strong><small>GESTIÓN ESCOLAR</small></span>
            </a>
            <div class="story-copy">
                <span class="story-kicker"><i class="fa-solid fa-sparkles"></i> EDUCACIÓN BÁSICA REGULAR</span>
                <h1>Un nuevo comienzo<br><em>para tu cuenta.</em></h1>
                <p>Elige una contraseña segura para volver a tu espacio institucional.</p>
                <div class="story-orbit" aria-hidden="true">
                    <span class="orbit-ring orbit-ring-one"></span>
                    <span class="orbit-ring orbit-ring-two"></span>
                    <span class="orbit-center"><i class="fa-solid fa-book-open-reader"></i></span>
                    <span class="orbit-node node-one"><i class="fa-solid fa-seedling"></i></span>
                    <span class="orbit-node node-two"><i class="fa-solid fa-compass"></i></span>
                    <span class="orbit-node node-three"><i class="fa-solid fa-lightbulb"></i></span>
                </div>
            </div>
            <div class="story-footer">
                <span><i class="fa-solid fa-shield-halved"></i> Datos protegidos · Acceso seguro</span>
                <span>HECHO PARA EBR <b>·</b> PERÚ</span>
            </div>
        </section>

        <section class="login-panel" aria-labelledby="reset-title">
            <div class="login-panel-top">
                <span>PLATAFORMA INSTITUCIONAL</span>
                <div class="login-panel-actions"><x-appearance-menu /><span class="login-secure"><i class="fa-solid fa-lock"></i> Acceso seguro</span></div>
            </div>
            <div class="login-form-wrap">
                <div class="login-intro">
                    <span class="form-overline">RECUPERACIÓN DE ACCESO</span>
                    <h2 id="reset-title">Crea una nueva contraseña</h2>
                    <p>Debe tener al menos 8 caracteres, mayúscula, minúscula y número.</p>
                </div>

                @if($errors->any())
                    <div class="login-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>{{ $errors->first('email') ?: $errors->first('password') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="login-form" data-password-recovery-form data-redirect-url="{{ route('login') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label class="form-label" for="email">Correo electrónico</label>
                        <div class="login-input-wrap @error('email') has-error @enderror">
                            <i class="fa-regular fa-envelope"></i>
                            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
                        </div>
                        @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Nueva contraseña</label>
                        <div class="login-input-wrap @error('password') has-error @enderror">
                            <i class="fa-solid fa-key"></i>
                            <input id="password" name="password" type="password" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye"></i></button>
                        </div>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="password_confirmation">Confirma la nueva contraseña</label>
                        <div class="login-input-wrap">
                            <i class="fa-solid fa-key"></i>
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye"></i></button>
                        </div>
                    </div>
                    <button class="btn login-submit" type="submit"><span>Guardar nueva contraseña</span><i class="fa-solid fa-arrow-right"></i></button>
                </form>
                <p class="mt-4"><a class="help-link" href="{{ route('login') }}"><i class="fa-solid fa-arrow-left me-1"></i> Volver a iniciar sesión</a></p>
            </div>
            <div class="login-panel-footer"><span>© {{ now()->year }} {{ config('app.name', 'AulaCore') }}</span><span>Privacidad <i class="fa-solid fa-circle"></i> Términos de uso</span></div>
        </section>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app-core.js') }}" defer></script>
    <script src="{{ asset('js/auth/password-reset.js') }}" defer></script>
</body>
</html>
