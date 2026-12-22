@extends('layouts.app')

@section('title', 'Resumen')

@section('content')
    @if(($portalDashboard ?? null) !== null)
        @include('portal.dashboard')
    @else
    <div class="dashboard-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> {{ now()->format('d/m/Y') }} <span class="eyebrow-dot">·</span> VISTA GENERAL</div>
            <h1>Buen día, {{ auth()->user()->nombres ?: auth()->user()->name }} <span class="wave-mark">✳</span></h1>
            <p class="heading-subtitle">Este es el pulso de tu institución para hoy.</p>
        </div>
        <button class="btn btn-quiet" type="button" data-dashboard-refresh><i class="fa-solid fa-rotate"></i><span>Actualizar vista</span></button>
    </div>

    <section class="welcome-banner">
        <div class="welcome-text">
            <span class="banner-overline"><i class="fa-solid fa-sun"></i> TU COMUNIDAD EDUCATIVA</span>
            <h2>{{ $institucion?->nombre_comercial ?? 'Institución sin configurar' }}</h2>
            <p>
                {{ $sedeActiva?->nombre ?? 'Selecciona una sede' }}
                <span class="banner-separator">/</span>
                {{ $anioEscolarActivo?->nombre ?? 'Sin año escolar activo' }}
            </p>
        </div>
        <div class="banner-art" aria-hidden="true">
            <span class="banner-sun"></span>
            <span class="banner-arch arch-back"></span>
            <span class="banner-arch arch-front"></span>
            <span class="banner-leaf leaf-one"><i class="fa-solid fa-leaf"></i></span>
            <span class="banner-leaf leaf-two"><i class="fa-solid fa-leaf"></i></span>
            <span class="banner-book"><i class="fa-solid fa-book-open"></i></span>
        </div>
        <span class="banner-index">01 <i class="fa-solid fa-arrow-up-right-from-square"></i></span>
    </section>

    <section class="kpi-grid" aria-label="Indicadores clave">
        <article class="kpi-card">
            <div class="kpi-topline"><span class="kpi-icon icon-mint"><i class="fa-solid fa-school"></i></span><span class="kpi-trend"><i class="fa-solid fa-circle-check"></i> Operativas</span></div>
            <div class="kpi-value">{{ number_format($sedesCount) }}</div>
            <div class="kpi-label">Sedes activas</div>
            <div class="kpi-footnote">{{ $sedeActiva?->nombre ?? 'Sin sede seleccionada' }}</div>
        </article>
        <article class="kpi-card">
            <div class="kpi-topline"><span class="kpi-icon icon-peach"><i class="fa-solid fa-person-chalkboard"></i></span><span class="kpi-trend"><i class="fa-solid fa-users"></i> En la institución</span></div>
            <div class="kpi-value">{{ number_format($personalCount) }}</div>
            <div class="kpi-label">Personal activo</div>
            <div class="kpi-footnote">Docentes y equipo administrativo</div>
        </article>
        <article class="kpi-card">
            <div class="kpi-topline"><span class="kpi-icon icon-lilac"><i class="fa-regular fa-calendar-check"></i></span><span class="kpi-trend {{ $periodoAbierto ? 'trend-open' : 'trend-quiet' }}"><i class="fa-solid fa-circle"></i> {{ $periodoAbierto ? 'Captura abierta' : 'Sin período abierto' }}</span></div>
            <div class="kpi-value kpi-value-text">{{ $periodoAbierto?->nombre ?? '—' }}</div>
            <div class="kpi-label">Período de evaluación</div>
            <div class="kpi-footnote">{{ $anioEscolarActivo?->nombre ?? 'Año escolar pendiente' }}</div>
        </article>
        <article class="kpi-card">
            <div class="kpi-topline"><span class="kpi-icon icon-blue"><i class="fa-solid fa-children"></i></span><span class="kpi-trend"><i class="fa-solid fa-id-card"></i> Año activo</span></div>
            <div class="kpi-value">{{ number_format($activeStudentsCount) }}</div>
            <div class="kpi-label">Estudiantes matriculados</div>
            <div class="kpi-footnote">{{ $studentLimit === null ? ($suscripcion?->plan ? 'Cuota sin límite configurado' : 'Sin plan vigente') : number_format($studentLimit).' plazas incluidas en el plan' }}</div>
        </article>
        <article class="kpi-card kpi-plan-card">
            <div class="kpi-topline"><span class="kpi-icon icon-yellow"><i class="fa-solid fa-gem"></i></span><span class="plan-mini-tag">SAAS</span></div>
            <div class="kpi-value kpi-value-text">{{ $suscripcion?->plan?->nombre ?? 'Sin plan' }}</div>
            <div class="kpi-label">Plan contratado</div>
            <div class="kpi-footnote">Estado <strong>{{ \App\Support\SchoolLabels::value($suscripcion?->estado ?? 'sin_suscripcion') }}</strong>@if($suscripcion?->fecha_fin) <span>·</span> hasta {{ $suscripcion->fecha_fin->format('d/m/Y') }}@endif</div>
        </article>
    </section>

    <section class="quota-card" aria-label="Uso de cuota de estudiantes">
        <div class="quota-copy">
            <span class="quota-icon"><i class="fa-solid fa-chart-simple"></i></span>
            <div><span class="section-kicker">CUOTA DEL PLAN</span><h2>Capacidad de matrícula</h2><p>Estudiantes activos en {{ $anioEscolarActivo?->nombre ?? 'el año escolar seleccionado' }}</p></div>
        </div>
        <div class="quota-meter-wrap">
            <div class="quota-meter-label"><strong>{{ number_format($activeStudentsCount) }}{{ $studentLimit === null ? '' : ' / '.number_format($studentLimit) }}</strong><span>{{ $studentLimit === null ? ($suscripcion?->plan ? 'Sin límite' : 'Sin plan vigente') : $studentQuotaLabel.' utilizado' }}</span></div>
            <div class="progress quota-meter" role="progressbar" aria-label="Uso de la cuota del plan" aria-valuenow="{{ number_format($studentQuotaPercent ?? 0, 2, '.', '') }}" aria-valuetext="{{ $studentQuotaLabel ?? 'Sin límite configurado' }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $studentQuotaBarWidth ?? 0 }}%"></div></div>
        </div>
        <a class="quota-link" href="{{ route('administration.enrollments.index') }}">Ver matrículas <i class="fa-solid fa-arrow-right"></i></a>
    </section>

    <section class="dashboard-lower-grid">
        <article class="setup-card">
            <div class="section-heading">
                <div><span class="section-kicker">PRIMEROS PASOS</span><h2>Tu institución, lista para crecer</h2><p>Completa estos puntos para dejar preparada la operación académica.</p></div>
                <div class="setup-progress"><span>{{ $checklistCompletado }}/{{ count($checklist) }}</span><small>completados</small></div>
            </div>
            <div class="progress setup-progress-bar" role="progressbar" aria-label="Configuración inicial" aria-valuenow="{{ (int) round($checklistCompletado / max(count($checklist), 1) * 100) }}" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar" style="width: {{ (int) round($checklistCompletado / max(count($checklist), 1) * 100) }}%"></div>
            </div>
            <div class="checklist-list">
                @foreach($checklist as $item)
                    <div class="checklist-item {{ $item['done'] ? 'is-done' : '' }}">
                        <span class="checklist-icon"><i class="fa-solid {{ $item['icon'] }}"></i></span>
                        <div class="checklist-copy"><strong>{{ $item['title'] }}</strong><small>{{ $item['detail'] }}</small></div>
                        <span class="checklist-state" aria-label="{{ $item['done'] ? 'Completado' : 'Pendiente' }}"><i class="fa-solid {{ $item['done'] ? 'fa-check' : 'fa-arrow-right' }}"></i></span>
                    </div>
                @endforeach
            </div>
            <div class="setup-card-footer"><i class="fa-regular fa-lightbulb"></i><span>Los próximos pasos agregan niveles, grados y secciones al año escolar.</span></div>
        </article>

        <aside class="snapshot-card">
            <div class="snapshot-header"><span class="section-kicker">EN UN VISTAZO</span><span class="snapshot-live"><i class="fa-solid fa-circle"></i> EN VIVO</span></div>
            <h2>El día en tu colegio</h2>
            <div class="snapshot-period">
                <span class="snapshot-period-icon"><i class="fa-regular fa-clock"></i></span>
                <div><small>VENTANA ACADÉMICA</small><strong>{{ $periodoAbierto?->nombre ?? 'Sin período abierto' }}</strong></div>
                <span class="snapshot-state {{ $periodoAbierto ? 'state-open' : 'state-pending' }}">{{ $periodoAbierto ? 'Abierto' : 'Pendiente' }}</span>
            </div>
            <div class="snapshot-divider"></div>
            <div class="snapshot-rows">
                <div><span><i class="fa-solid fa-location-dot"></i> Sede actual</span><strong>{{ $sedeActiva?->nombre ?? 'Sin seleccionar' }}</strong></div>
                <div><span><i class="fa-regular fa-calendar"></i> Año escolar</span><strong>{{ $anioEscolarActivo?->anio ?? '—' }}</strong></div>
                <div><span><i class="fa-solid fa-cubes"></i> Módulos de plan</span><strong>{{ is_countable($suscripcion?->plan?->modulos_habilitados_json) ? count($suscripcion->plan->modulos_habilitados_json) : 0 }} activos</strong></div>
            </div>
            <div class="snapshot-note"><span class="note-symbol"><i class="fa-solid fa-sparkles"></i></span><p>Un espacio más claro para acompañar cada aprendizaje.</p></div>
        </aside>
    </section>

    <footer class="dashboard-footer"><span>{{ config('app.name', 'AulaCore') }} <b>·</b> Sistema de gestión educativa</span><span><i class="fa-solid fa-shield-halved"></i> Conexión protegida</span></footer>
    @endif
@endsection
