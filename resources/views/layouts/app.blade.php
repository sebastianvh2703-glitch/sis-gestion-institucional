<!doctype html>
<html lang="es" data-bs-theme="light" data-palette="indigo">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="flash-notify" content="{{ session('notify') ? '1' : '0' }}">
    <meta name="vapid-public-key" content="{{ config('webpush.vapid.public_key', '') }}">
    <meta name="theme-color" content="#f7f8fa">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name', 'AulaCore') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('icons/aulacore-180.png') }}">
    <title>@yield('title', 'Panel') · {{ config('app.name', 'AulaCore') }}</title>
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
    @stack('styles')
</head>
<body class="app-shell">
    @php
        $currentUser = auth()->user();
        $portalRole = $institucion ? app(\App\Policies\PortalPolicy::class)->roleFor($currentUser, $institucion) : null;
        $displayName = $currentUser->nombres ?: $currentUser->name;
        $nameParts = preg_split('/\s+/', trim($displayName)) ?: [];
        $userInitials = collect($nameParts)->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    @endphp

    <div class="sidebar-scrim" data-sidebar-close></div>
    <aside class="app-sidebar" id="appSidebar" aria-label="Navegación principal">
        <a class="brand-lockup" href="{{ route('dashboard') }}">
            <span class="brand-mark"><i class="fa-solid fa-book-open"></i></span>
            <span class="brand-copy">
                <strong>{{ config('app.name', 'AulaCore') }}</strong>
                <small>GESTIÓN ESCOLAR</small>
            </span>
        </a>

        <div class="sidebar-tenant">
            <span class="tenant-monogram">{{ mb_substr($institucion?->nombre_comercial ?? 'I', 0, 1) }}</span>
            <span class="tenant-copy">
                <small>INSTITUCIÓN ACTIVA</small>
                <strong>{{ $institucion?->nombre_comercial ?? 'Sin institución' }}</strong>
            </span>
        </div>

        <nav class="sidebar-nav">
            @if($currentUser->es_superadmin)
                <p class="nav-eyebrow">PLATAFORMA</p>
                <a href="{{ route('saas.institutions.index') }}" class="sidebar-link {{ request()->routeIs('saas.institutions.*', 'saas.plans.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-building-shield"></i><span>Panel SaaS</span>
                    @if(request()->routeIs('saas.institutions.*', 'saas.plans.*'))<span class="active-dot"></span>@endif
                </a>
            @endif
            <p class="nav-eyebrow">ESPACIO DE TRABAJO</p>
            <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                <i class="fa-solid fa-grip"></i><span>Resumen</span><span class="active-dot"></span>
            </a>

            @if($portalRole)
                <p class="nav-eyebrow nav-eyebrow-spaced">MI PORTAL</p>
                <a href="{{ route('portal.grades.index') }}" class="sidebar-link {{ request()->routeIs('portal.grades.*') ? 'is-active' : '' }}">
                    <i class="fa-solid fa-book-open-reader"></i><span>Notas y libreta</span>
                    @if(request()->routeIs('portal.grades.*'))<span class="active-dot"></span>@endif
                </a>
                <a href="{{ route('portal.attendance.index') }}" class="sidebar-link {{ request()->routeIs('portal.attendance.*') ? 'is-active' : '' }} {{ $planPermite('asistencia') ? '' : 'is-locked' }}" @unless($planPermite('asistencia')) data-feature-locked title="La asistencia del portal está disponible en Pro y Enterprise" @endunless>
                    <i class="fa-solid fa-calendar-check"></i><span>Mi asistencia</span>
                    @unless($planPermite('asistencia'))<span class="plan-pill">PRO</span>@endunless
                    @if(request()->routeIs('portal.attendance.*'))<span class="active-dot"></span>@endif
                </a>
                @if($portalRole === 'padre_apoderado')
                    <a href="{{ route('portal.account.index') }}" class="sidebar-link {{ request()->routeIs('portal.account.*') ? 'is-active' : '' }} {{ $planPermite('tesoreria') ? '' : 'is-locked' }}" @unless($planPermite('tesoreria')) data-feature-locked title="El estado de cuenta está disponible en Pro y Enterprise" @endunless>
                        <i class="fa-regular fa-credit-card"></i><span>Estado de cuenta</span>
                        @unless($planPermite('tesoreria'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('portal.account.*'))<span class="active-dot"></span>@endif
                    </a>
                @endif
            @endif

            <p class="nav-eyebrow nav-eyebrow-spaced">INSTITUCIONAL</p>
            @if($institucion)
                @can('viewConfiguration', $institucion)
                    <a href="{{ route('institutional.configuration.index') }}" class="sidebar-link {{ request()->routeIs('institutional.configuration.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-sliders"></i><span>Configuración</span>@if(request()->routeIs('institutional.configuration.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('viewSedes', $institucion)
                    <a href="{{ route('institutional.sedes.index') }}" class="sidebar-link {{ request()->routeIs('institutional.sedes.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-school"></i><span>Sedes</span>
                        @if(request()->routeIs('institutional.sedes.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('viewYears', $institucion)
                    <a href="{{ route('institutional.school-years.index') }}" class="sidebar-link {{ request()->routeIs('institutional.school-years.*', 'institutional.periods.*') ? 'is-active' : '' }}">
                        <i class="fa-regular fa-calendar-days"></i><span>Años escolares</span>
                        @if(request()->routeIs('institutional.school-years.*', 'institutional.periods.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif
            @if($institucion)
                @can('audit.viewInstitution', $institucion)
                    <a href="{{ route('institutional.audit.index') }}" class="sidebar-link {{ request()->routeIs('institutional.audit.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-clock-rotate-left"></i><span>Auditoría del sistema</span>
                        @if(request()->routeIs('institutional.audit.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('analytics.view', $institucion)
                    <a href="{{ route('analytics.index') }}" class="sidebar-link {{ request()->routeIs('analytics.*') ? 'is-active' : '' }} {{ $planPermite('analitica_avanzada') ? '' : 'is-locked' }}" @unless($planPermite('analitica_avanzada')) data-feature-locked title="Analítica avanzada está disponible en los planes Pro y Enterprise" @endunless>
                        <i class="fa-solid fa-chart-pie"></i><span>Analítica avanzada</span>
                        @unless($planPermite('analitica_avanzada'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('analytics.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('manageRoles', $institucion)
                    <a href="{{ route('institutional.roles.index') }}" class="sidebar-link {{ request()->routeIs('institutional.roles.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-user-shield"></i><span>Roles y permisos</span>
                        @if(request()->routeIs('institutional.roles.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif
            <p class="nav-eyebrow nav-eyebrow-spaced">ACADÉMICA</p>
            @if($institucion)
                @can('viewStructure', $institucion)
                    <a href="{{ route('academic.structure.index') }}" class="sidebar-link {{ request()->routeIs('academic.structure.*', 'academic.levels.*', 'academic.grades.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-layer-group"></i><span>Estructura EBR</span>
                        @if(request()->routeIs('academic.structure.*', 'academic.levels.*', 'academic.grades.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('viewSections', $institucion)
                    <a href="{{ route('academic.sections.index') }}" class="sidebar-link {{ request()->routeIs('academic.sections.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-people-roof"></i><span>Secciones y tutores</span>
                        @if(request()->routeIs('academic.sections.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('viewCurriculum', $institucion)
                    <a href="{{ route('academic.curriculum.index') }}" class="sidebar-link {{ request()->routeIs('academic.curriculum.*', 'academic.areas.*', 'academic.competencies.*', 'academic.mesh.*', 'academic.assignments.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-book-open-reader"></i><span>Currículo y horas</span>
                        @if(request()->routeIs('academic.curriculum.*', 'academic.areas.*', 'academic.competencies.*', 'academic.mesh.*', 'academic.assignments.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif
            @if($institucion)
                @can('evaluation.view', $institucion)
                    @can('evaluation.manageCriteria', $institucion)
                        <a href="{{ route('academic.evaluation.criteria.index') }}" class="sidebar-link {{ request()->routeIs('academic.evaluation.criteria.*') ? 'is-active' : '' }}">
                            <i class="fa-solid fa-sliders"></i><span>Criterios y escalas</span>
                            @if(request()->routeIs('academic.evaluation.criteria.*'))<span class="active-dot"></span>@endif
                        </a>
                    @endcan
                    <a href="{{ route('academic.grades.index') }}" class="sidebar-link {{ request()->routeIs('academic.grades.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-table-cells-large"></i><span>Registro de calificaciones</span>
                        @if(request()->routeIs('academic.grades.*'))<span class="active-dot"></span>@endif
                    </a>
                    <a href="{{ route('academic.attendance.index') }}" class="sidebar-link {{ request()->routeIs('academic.attendance.*') ? 'is-active' : '' }} {{ $planPermite('asistencia') ? '' : 'is-locked' }}" @unless($planPermite('asistencia')) data-feature-locked @endunless>
                        <i class="fa-solid fa-calendar-check"></i><span>Asistencia diaria</span>
                        @unless($planPermite('asistencia'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('academic.attendance.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('risk.view', $institucion)
                        <a href="{{ route('academic.risk-alerts.index') }}" class="sidebar-link {{ request()->routeIs('academic.risk-alerts.*') ? 'is-active' : '' }} {{ $planPermite('alertas_riesgo') ? '' : 'is-locked' }}" @unless($planPermite('alertas_riesgo')) data-feature-locked @endunless>
                            <i class="fa-solid fa-triangle-exclamation"></i><span>Alertas de riesgo</span>
                            @unless($planPermite('alertas_riesgo'))<span class="plan-pill">ENTERPRISE</span>@endunless
                            @if(request()->routeIs('academic.risk-alerts.*'))<span class="active-dot"></span>@endif
                        </a>
                @endcan
            @endif

            <p class="nav-eyebrow nav-eyebrow-spaced">ADMINISTRATIVA</p>
            @if($institucion)
                @can('viewPersonal', $institucion)
                    <a href="{{ route('administration.personal.index') }}" class="sidebar-link {{ request()->routeIs('administration.personal.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-people-group"></i><span>Talento humano</span>
                        @if(request()->routeIs('administration.personal.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('viewStudents', $institucion)
                    <a href="{{ route('administration.students.index') }}" class="sidebar-link {{ request()->routeIs('administration.students.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-children"></i><span>Estudiantes y familias</span>
                        @if(request()->routeIs('administration.students.*'))<span class="active-dot"></span>@endif
                    </a>
                    <a href="{{ route('administration.enrollments.index') }}" class="sidebar-link {{ request()->routeIs('administration.enrollments.*') ? 'is-active' : '' }}">
                        <i class="fa-solid fa-address-card"></i><span>Matrículas</span>
                        @if(request()->routeIs('administration.enrollments.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif
            @if($institucion)
                @can('treasury.view', $institucion)
                    @can('treasury.manage', $institucion)
                        <a href="{{ route('treasury.concepts.index') }}" class="sidebar-link {{ request()->routeIs('treasury.concepts.*') ? 'is-active' : '' }} {{ $planPermite('tesoreria') ? '' : 'is-locked' }}" @unless($planPermite('tesoreria')) data-feature-locked @endunless>
                            <i class="fa-solid fa-receipt"></i><span>Conceptos y cuotas</span>@unless($planPermite('tesoreria'))<span class="plan-pill">PRO</span>@endunless
                            @if(request()->routeIs('treasury.concepts.*'))<span class="active-dot"></span>@endif
                        </a>
                    @endcan
                    <a href="{{ route('treasury.cash.index') }}" class="sidebar-link {{ request()->routeIs('treasury.cash.*') ? 'is-active' : '' }} {{ $planPermite('tesoreria') ? '' : 'is-locked' }}" @unless($planPermite('tesoreria')) data-feature-locked @endunless>
                        <i class="fa-solid fa-cash-register"></i><span>Caja y cobranza</span>@unless($planPermite('tesoreria'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('treasury.cash.*'))<span class="active-dot"></span>@endif
                    </a>
                    <a href="{{ route('treasury.movements.index') }}" class="sidebar-link {{ request()->routeIs('treasury.movements.*') ? 'is-active' : '' }} {{ $planPermite('tesoreria') ? '' : 'is-locked' }}" @unless($planPermite('tesoreria')) data-feature-locked @endunless>
                        <i class="fa-solid fa-file-invoice-dollar"></i><span>Comprobantes y egresos</span>@unless($planPermite('tesoreria'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('treasury.movements.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif

            <p class="nav-eyebrow nav-eyebrow-spaced">SOCIAL</p>
            @if($institucion)
                @can('social.viewCommunications', $institucion)
                    <a href="{{ route('social.communications.index') }}" class="sidebar-link {{ request()->routeIs('social.communications.*') ? 'is-active' : '' }}">
                        <i class="fa-regular fa-newspaper"></i><span>Comunicados y noticias</span>
                        @if(request()->routeIs('social.communications.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('social.viewAgenda', $institucion)
                    <a href="{{ route('social.agenda.index') }}" class="sidebar-link {{ request()->routeIs('social.agenda.*') ? 'is-active' : '' }} {{ $planPermite('agenda') ? '' : 'is-locked' }}" @unless($planPermite('agenda')) data-feature-locked @endunless>
                        <i class="fa-regular fa-calendar-check"></i><span>Agenda digital</span>
                        @unless($planPermite('agenda'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('social.agenda.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
                @can('social.viewChat', $institucion)
                    <a href="{{ route('social.chat.index') }}" class="sidebar-link {{ request()->routeIs('social.chat.*') ? 'is-active' : '' }} {{ $planPermite('chat') ? '' : 'is-locked' }}" @unless($planPermite('chat')) data-feature-locked @endunless>
                        <i class="fa-regular fa-message"></i><span>Chat auditado</span>
                        @unless($planPermite('chat'))<span class="plan-pill">PRO</span>@endunless
                        @if(request()->routeIs('social.chat.*'))<span class="active-dot"></span>@endif
                    </a>
                @endcan
            @endif
        </nav>

        <div class="sidebar-bottom">
            <div class="support-card">
                <span class="support-icon"><i class="fa-regular fa-life-ring"></i></span>
                <div><strong>¿Necesitas ayuda?</strong><small>Estamos para acompañarte</small></div>
                <i class="fa-solid fa-arrow-up-right-from-square support-arrow"></i>
            </div>
            <div class="sidebar-version"><span class="status-led"></span> Plataforma segura <span>v1.0</span></div>
        </div>
    </aside>

    <main class="app-main">
        <header class="topbar">
            <button class="icon-button sidebar-toggle" type="button" aria-label="Abrir menú" aria-controls="appSidebar" aria-expanded="false" data-sidebar-toggle>
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="topbar-context">
                <span class="context-label">CONTEXTO DE TRABAJO</span>
                <div class="context-selectors">
                    <label class="context-select-wrap" aria-label="Sede activa">
                        <i class="fa-solid fa-location-dot"></i>
                        <select id="sedeSwitcher" data-context-switch data-endpoint="{{ route('context.sede') }}" data-field="sede_id" @disabled($sedesDisponibles->isEmpty())>
                            @forelse($sedesDisponibles as $opcionSede)
                                <option value="{{ $opcionSede->id }}" @selected($sede?->id === $opcionSede->id)>{{ $opcionSede->nombre }}</option>
                            @empty
                                <option value="">Sin sede activa</option>
                            @endforelse
                        </select>
                        <i class="fa-solid fa-chevron-down selector-chevron"></i>
                    </label>
                    <span class="context-divider"></span>
                    <label class="context-select-wrap year-select-wrap" aria-label="Año escolar activo">
                        <i class="fa-regular fa-calendar"></i>
                        <select id="yearSwitcher" data-context-switch data-endpoint="{{ route('context.anio-escolar') }}" data-field="anio_escolar_id" @disabled($aniosDisponibles->isEmpty())>
                            @forelse($aniosDisponibles as $opcionAnio)
                                <option value="{{ $opcionAnio->id }}" @selected($anio_escolar?->id === $opcionAnio->id)>{{ $opcionAnio->anio }}</option>
                            @empty
                                <option value="">Sin año activo</option>
                            @endforelse
                        </select>
                        <i class="fa-solid fa-chevron-down selector-chevron"></i>
                    </label>
                </div>
            </div>

            <div class="topbar-actions">
                <x-appearance-menu />
                <span class="plan-status"><span class="plan-status-dot"></span>{{ $suscripcionActiva?->plan?->nombre ?? 'Sin plan' }}</span>
                <div class="notification-center" data-notification-center
                     data-summary-url="{{ route('notifications.summary') }}"
                     data-read-all-url="{{ route('notifications.read-all') }}"
                     data-read-url="{{ url('/notificaciones') }}"
                     data-subscribe-url="{{ route('notifications.push.subscribe') }}"
                     data-test-url="{{ route('notifications.test') }}"
                     data-preferences-url="{{ route('notifications.preferences') }}">
                    <button class="icon-button notification-button" type="button" aria-label="Abrir notificaciones"
                            aria-controls="notificationPanel" aria-expanded="false" data-notification-toggle>
                        <i class="fa-regular fa-bell" aria-hidden="true"></i>
                        <span class="notification-count" data-notification-count hidden></span>
                    </button>
                    <section class="notification-panel" id="notificationPanel" aria-label="Centro de notificaciones" data-notification-panel hidden>
                        <header class="notification-panel-header">
                            <div><span class="section-kicker">AULACORE · AVISOS</span><h2>Notificaciones</h2><p data-notification-summary>Actualizando tu bandeja…</p></div>
                            <button class="notification-mark-all" type="button" data-notification-read-all>Marcar todas como leídas</button>
                        </header>
                        <div class="notification-panel-list" data-notification-items aria-live="polite"></div>
                        <div class="notification-panel-footer">
                            <a href="{{ route('notifications.index') }}"><i class="fa-solid fa-inbox"></i> Ver todas</a>
                            <a href="{{ route('notifications.preferences') }}"><i class="fa-solid fa-sliders"></i> Preferencias</a>
                            <button type="button" data-push-enable><i class="fa-regular fa-bell"></i> Activar alertas en este dispositivo</button>
                            <p class="notification-permission" data-push-permission aria-live="polite"></p>
                            <div class="ios-pwa-guide" data-ios-pwa-guide hidden>
                                <strong>Activa las alertas en iPhone o iPad</strong>
                                <span>1. En Safari, toca <b>Compartir</b> y elige <b>Añadir a pantalla de inicio</b>.</span>
                                <span>2. Abre AulaCore desde el nuevo icono y activa las notificaciones aquí.</span>
                            </div>
                        </div>
                    </section>
                </div>
                <div class="topbar-user">
                    <span class="user-avatar">{{ mb_strtoupper($userInitials) }}</span>
                    <span class="user-identity"><strong>{{ $displayName }}</strong><small>{{ $currentUser->es_superadmin ? 'SuperAdmin SaaS' : ($currentUser->personalInstitucional?->cargo ?? 'Usuario institucional') }} · <a href="{{ route('account.security.index') }}">Seguridad</a></small></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="icon-button logout-button" type="submit" aria-label="Cerrar sesión" title="Cerrar sesión">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <div class="page-content">
            @if($currentUser->es_superadmin && $institucion && !request()->routeIs('saas.*'))
                <div class="alert saas-override-banner" role="note">
                    <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                    <span><strong>Operando como SuperAdmin.</strong> Este colegio tiene el plan {{ $suscripcionActiva?->plan?->nombre ?? 'sin suscripción activa' }}; el plan se muestra como referencia y no limita tus acciones administrativas.</span>
                </div>
            @endif
            @yield('content')
        </div>
    </main>

    @if(session('notify'))
        <div id="flash-notify" hidden
             data-status="{{ session('notify.status', 'info') }}"
             data-title="{{ session('notify.title', '') }}"
             data-text="{{ session('notify.text', '') }}"></div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/js/bootstrap.bundle.min.js" integrity="sha384-WyOxWvTyr1QaMPfiPJSv76iReVthorl5uWlFtZPyK0IEB0hGzo9y5Bp9mYanr8Bu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/simple-notify@1.0.6/dist/simple-notify.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app-core.js') }}" defer></script>
    <script src="{{ asset('js/notifications/center.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
