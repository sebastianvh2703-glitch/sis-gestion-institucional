@extends('layouts.app')

@section('title', 'Resumen')

@section('content')
    @if(($portalDashboard ?? null) !== null)
        @include('portal.dashboard')
    @else
    <div class="dashboard-page">
        <x-ui.page-header
            :title="'Buen día, '.(auth()->user()->nombres ?: auth()->user()->name)"
            description="Este es el pulso de tu institución para hoy."
            :eyebrow="now()->format('d/m/Y').' · VISTA GENERAL'"
            class="dashboard-heading"
        >
            <x-slot:actions>
                <button class="btn btn-outline-primary dashboard-refresh" type="button" data-dashboard-refresh>
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i><span>Actualizar vista</span>
                </button>
            </x-slot:actions>
        </x-ui.page-header>

        <section class="welcome-banner">
            <div class="welcome-text">
                <span class="banner-overline">COMUNIDAD EDUCATIVA</span>
                <h2>{{ $institucion?->nombre_comercial ?? 'Institución sin configurar' }}</h2>
                <p>{{ $sedeActiva?->nombre ?? 'Selecciona una sede' }} <span class="banner-separator">·</span> {{ $anioEscolarActivo?->nombre ?? 'Sin año escolar activo' }}</p>
            </div>
            <span class="welcome-period">{{ $anioEscolarActivo?->anio ?? '—' }}</span>
        </section>

        <section class="kpi-grid" aria-label="Indicadores clave">
            <x-ui.stat-card label="Sedes activas" :value="number_format($sedesCount)" icon="fa-solid fa-school" :hint="$sedeActiva?->nombre ?? 'Sin sede seleccionada'" class="dashboard-stat-card tabular-nums" />
            <x-ui.stat-card label="Personal activo" :value="number_format($personalCount)" icon="fa-solid fa-person-chalkboard" hint="Docentes y equipo administrativo" class="dashboard-stat-card tabular-nums" />
            <x-ui.stat-card label="Período de evaluación" :value="$periodoAbierto?->nombre ?? '—'" icon="fa-regular fa-calendar-check" :hint="$periodoAbierto ? 'Captura abierta' : 'Sin período abierto'" class="dashboard-stat-card" />
            <x-ui.stat-card label="Estudiantes matriculados" :value="number_format($activeStudentsCount)" icon="fa-solid fa-children" :hint="$studentLimit === null ? ($suscripcion?->plan ? 'Cuota sin límite configurado' : 'Sin plan vigente') : number_format($studentLimit).' plazas incluidas en el plan'" class="dashboard-stat-card tabular-nums" />
            <x-ui.stat-card label="Plan contratado" :value="$suscripcion?->plan?->nombre ?? 'Sin plan'" icon="fa-solid fa-gem" :hint="\App\Support\SchoolLabels::value($suscripcion?->estado ?? 'sin_suscripcion').($suscripcion?->fecha_fin ? ' · hasta '.$suscripcion->fecha_fin->format('d/m/Y') : '')" class="dashboard-stat-card" />
        </section>

        <section class="quota-card" aria-label="Uso de cuota de estudiantes">
            <div class="quota-copy">
                <span class="quota-icon" aria-hidden="true"><i class="fa-solid fa-chart-simple"></i></span>
                <div><span class="section-kicker">CUOTA DEL PLAN</span><h2>Capacidad de matrícula</h2><p>Estudiantes activos en {{ $anioEscolarActivo?->nombre ?? 'el año escolar seleccionado' }}</p></div>
            </div>
            @if($anioEscolarActivo)
                <div class="quota-meter-wrap">
                    <div class="quota-meter-label"><strong class="tabular-nums">{{ number_format($activeStudentsCount) }}{{ $studentLimit === null ? '' : ' / '.number_format($studentLimit) }}</strong><span>{{ $studentLimit === null ? ($suscripcion?->plan ? 'Sin límite' : 'Sin plan vigente') : $studentQuotaLabel.' utilizado' }}</span></div>
                    <div class="progress quota-meter" role="progressbar" aria-label="Uso de la cuota del plan" aria-valuenow="{{ number_format($studentQuotaPercent ?? 0, 2, '.', '') }}" aria-valuetext="{{ $studentQuotaLabel ?? 'Sin límite configurado' }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width: {{ $studentQuotaBarWidth ?? 0 }}%"></div></div>
                </div>
            @else
                <x-ui.empty-state title="Año escolar pendiente" description="Selecciona o configura un año escolar para revisar la capacidad de matrícula." icon="fa-regular fa-calendar" class="dashboard-quota-empty" />
            @endif
            <a class="quota-link" href="{{ route('administration.enrollments.index') }}">Ver matrículas <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
        </section>

    <section class="dashboard-lower-grid">
        <article class="setup-card">
            <div class="section-heading">
                <div><span class="section-kicker">PRIMEROS PASOS</span><h2>Tu institución, lista para crecer</h2><p>Completa estos puntos para dejar preparada la operación académica.</p></div>
                <div class="setup-progress"><span class="tabular-nums">{{ $checklistCompletado }}/{{ count($checklist) }}</span><small>completados</small></div>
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
                <x-ui.badge :variant="$periodoAbierto ? 'success' : 'warning'" class="snapshot-state">{{ $periodoAbierto ? 'Abierto' : 'Pendiente' }}</x-ui.badge>
            </div>
            <div class="snapshot-divider"></div>
            <div class="snapshot-rows">
                <div><span><i class="fa-solid fa-location-dot"></i> Sede actual</span><strong>{{ $sedeActiva?->nombre ?? 'Sin seleccionar' }}</strong></div>
                <div><span><i class="fa-regular fa-calendar"></i> Año escolar</span><strong>{{ $anioEscolarActivo?->anio ?? '—' }}</strong></div>
                <div><span><i class="fa-solid fa-cubes"></i> Módulos de plan</span><strong class="tabular-nums">{{ is_countable($suscripcion?->plan?->modulos_habilitados_json) ? count($suscripcion->plan->modulos_habilitados_json) : 0 }} activos</strong></div>
            </div>
            <div class="snapshot-note"><span class="note-symbol"><i class="fa-solid fa-sparkles"></i></span><p>Un espacio más claro para acompañar cada aprendizaje.</p></div>
        </aside>
    </section>

    <footer class="dashboard-footer"><span>{{ config('app.name', 'AulaCore') }} <b>·</b> Sistema de gestión educativa</span><span><i class="fa-solid fa-shield-halved"></i> Conexión protegida</span></footer>
    </div>
    @endif
@endsection
