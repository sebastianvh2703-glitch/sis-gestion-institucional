@props([
    'pageTitle',
    'eyebrow',
    'heading',
    'description',
])
<!doctype html>
<html lang="es" data-mode="light" data-bs-theme="light" data-palette="petroleo">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#f3f7f7">
    <title>{{ $pageTitle }}</title>
    <x-ui.theme-bootstrap />
    <link rel="stylesheet" href="{{ asset('css/font-faces.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/5.3.9/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/6.7.2/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/simple-notify/1.0.6/simple-notify.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/sweetalert2/11.26.28/sweetalert2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="auth-page">
    <main class="auth-layout">
        <aside class="auth-story" aria-label="AulaCore, gestión escolar">
            <a href="{{ route('login') }}" class="brand-lockup auth-brand">
                <span class="brand-mark rounded-circle"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                <span class="brand-copy"><strong>{{ config('app.name', 'AulaCore') }}</strong><small>GESTIÓN ESCOLAR</small></span>
            </a>

            <div class="auth-story-content">
                <span class="auth-story-kicker">EDUCACIÓN BÁSICA REGULAR <span aria-hidden="true">·</span> PERÚ</span>
                <h1>Una comunidad.<br><em>Un mejor comienzo.</em></h1>
                <p class="auth-story-summary">El espacio de trabajo que conecta la vida académica, administrativa y humana de tu institución.</p>

                <ul class="auth-value-list" aria-label="Herramientas para la gestión escolar">
                    <li>
                        <span class="auth-value-icon"><i class="fa-solid fa-book-open-reader" aria-hidden="true"></i></span>
                        <span><strong>Trayectorias acompañadas</strong><small>Matrícula, asistencia y aprendizajes en contexto.</small></span>
                    </li>
                    <li>
                        <span class="auth-value-icon"><i class="fa-solid fa-compass" aria-hidden="true"></i></span>
                        <span><strong>Gestión cotidiana conectada</strong><small>Información escolar en un mismo espacio.</small></span>
                    </li>
                    <li>
                        <span class="auth-value-icon"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i></span>
                        <span><strong>Acceso responsable</strong><small>Permisos y datos cuidados para cada comunidad.</small></span>
                    </li>
                </ul>
            </div>

            <div class="auth-story-footer">
                <span><i class="fa-solid fa-lock" aria-hidden="true"></i> Plataforma institucional segura</span>
                <span>© {{ now()->year }} {{ config('app.name', 'AulaCore') }}</span>
            </div>
        </aside>

        <section class="auth-panel" aria-labelledby="access-heading">
            <header class="auth-panel-top">
                <span class="auth-context">ACCESO INSTITUCIONAL</span>
                <a class="auth-mobile-brand" href="{{ route('login') }}" aria-label="{{ config('app.name', 'AulaCore') }} - iniciar sesión">
                    <span class="brand-mark rounded-circle"><i class="fa-solid fa-book-open" aria-hidden="true"></i></span>
                    <strong>{{ config('app.name', 'AulaCore') }}</strong>
                </a>
                <div class="auth-controls">
                    <x-appearance-menu />
                    <x-ui.mode-toggle />
                </div>
            </header>

            <div class="auth-content">
                <div class="auth-heading">
                    <span class="auth-eyebrow">{{ $eyebrow }}</span>
                    <h2 id="access-heading">{{ $heading }}</h2>
                    <p>{{ $description }}</p>
                </div>
                {{ $slot }}
            </div>

            <footer class="auth-footer">
                <span>Un espacio seguro para acompañar cada trayectoria escolar.</span>
                <span>MANEJO RESPONSABLE DE LA INFORMACIÓN</span>
            </footer>
        </section>
    </main>

    @if(session('notify'))
        <div id="flash-notify" hidden data-status="{{ session('notify.status', 'info') }}" data-title="{{ session('notify.title', '') }}" data-text="{{ session('notify.text', '') }}"></div>
    @endif
    <script src="{{ asset('vendor/bootstrap/5.3.9/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/simple-notify/1.0.6/simple-notify.min.js') }}"></script>
    <script src="{{ asset('vendor/sweetalert2/11.26.28/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/app-core.js') }}" defer></script>
    <script src="{{ asset('js/auth/password-reset.js') }}" defer></script>
    <script src="{{ asset('js/auth/access.js') }}" defer></script>
</body>
</html>
