<!doctype html>
<html lang="es" data-bs-theme="light" data-palette="indigo">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sesión · {{ config('app.name', 'AulaCore') }}</title>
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
                <h1>Una comunidad.<br><em>Un mejor comienzo.</em></h1>
                <p>El espacio de trabajo que conecta la vida académica, administrativa y humana de tu institución.</p>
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

        <section class="login-panel" aria-labelledby="login-title">
            <div class="login-panel-top">
                <span>PLATAFORMA INSTITUCIONAL</span>
                <div class="login-panel-actions"><x-appearance-menu /><span class="login-secure"><i class="fa-solid fa-lock"></i> Acceso seguro</span></div>
            </div>
            <div class="login-form-wrap">
                <div class="login-intro">
                    <span class="form-overline">QUÉ BUENO TENERTE DE VUELTA</span>
                    <h2 id="login-title">Inicia sesión</h2>
                    <p>Ingresa con tu correo institucional o número de documento.</p>
                </div>

                @if($errors->any())
                    <div class="login-error" role="alert">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>{{ $errors->first('identifier') ?: $errors->first('password') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="login-form">
                    @csrf
                    <div class="mb-4">
                        <label class="form-label" for="identifier">Correo o número de documento</label>
                        <div class="login-input-wrap @error('identifier') has-error @enderror">
                            <i class="fa-regular fa-user"></i>
                            <input id="identifier" name="identifier" type="text" value="{{ old('identifier') }}" autocomplete="username" placeholder="nombre@institucion.edu.pe" required autofocus>
                        </div>
                        @error('identifier')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <div class="password-label-row"><label class="form-label" for="password">Contraseña</label><span class="field-note">Acceso protegido</span></div>
                        <div class="login-input-wrap @error('password') has-error @enderror">
                            <i class="fa-solid fa-key"></i>
                            <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Escribe tu contraseña" required>
                            <button type="button" class="password-toggle" aria-label="Mostrar contraseña" data-password-toggle><i class="fa-regular fa-eye"></i></button>
                        </div>
                        @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>

                    <div class="login-options">
                        <label class="remember-control"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span class="custom-check"><i class="fa-solid fa-check"></i></span><span>Recordarme en este dispositivo</span></label>
                        <a class="help-link" href="{{ route('password.request') }}">¿Olvidaste tu contraseña?</a>
                    </div>

                    <button class="btn login-submit" type="submit"><span>Entrar a mi espacio</span><i class="fa-solid fa-arrow-right"></i></button>
                </form>

                <div class="login-assurance"><span class="assurance-icon"><i class="fa-solid fa-fingerprint"></i></span><p>Tu acceso está protegido con verificación segura y sesión cifrada.</p></div>
            </div>
            <div class="login-panel-footer"><span>© {{ now()->year }} {{ config('app.name', 'AulaCore') }}</span><span>Privacidad <i class="fa-solid fa-circle"></i> Términos de uso</span></div>
        </section>
    </main>

    @if(session('notify'))
        <div id="flash-notify" hidden data-status="{{ session('notify.status', 'info') }}" data-title="{{ session('notify.title', '') }}" data-text="{{ session('notify.text', '') }}"></div>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app-core.js') }}" defer></script>
</body>
</html>
