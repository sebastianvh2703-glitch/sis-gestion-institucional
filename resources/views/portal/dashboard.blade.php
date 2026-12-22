<div class="portal-page portal-dashboard">
    <div class="portal-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> {{ now()->format('d/m/Y') }} <span class="eyebrow-dot">·</span> MI PORTAL</div>
            <h1>Hola, {{ auth()->user()->nombres ?: auth()->user()->name }}</h1>
            <p class="heading-subtitle">Un resumen claro de tus aprendizajes y comunicaciones.</p>
        </div>
        <span class="portal-year-chip"><i class="fa-regular fa-calendar"></i> {{ $anioEscolarActivo?->nombre ?? 'Sin año escolar activo' }}</span>
    </div>

    <section class="portal-welcome">
        <div class="portal-welcome-mark"><i class="fa-solid fa-book-open-reader"></i></div>
        <div>
            <span class="section-kicker">{{ config('app.name', 'AulaCore') }} · {{ $portalDashboard['role'] === 'estudiante' ? 'ESTUDIANTE' : 'FAMILIA' }}</span>
            <h2>{{ $institucion?->nombre_comercial ?? 'Comunidad educativa' }}</h2>
            <p>{{ $sedeActiva?->nombre ?? 'Sede por confirmar' }} <span>·</span> Información académica y familiar en un solo lugar.</p>
        </div>
        <i class="fa-solid fa-sun portal-welcome-sun" aria-hidden="true"></i>
    </section>

    <section class="portal-kpi-grid" aria-label="Resumen del portal">
        <article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-children"></i></span><strong>{{ $portalDashboard['students']->count() }}</strong><span>{{ $portalDashboard['role'] === 'estudiante' ? 'Matrícula activa' : 'Hijos en el año activo' }}</span></article>
        <article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-solid fa-chart-line"></i></span><strong>{{ $portalDashboard['attendance_percent'] === null ? '—' : $portalDashboard['attendance_percent'].'%' }}</strong><span>Asistencia de los últimos 30 días</span></article>
        <article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-regular fa-pen-to-square"></i></span><strong>{{ $portalDashboard['pending_agenda'] }}</strong><span>Lecturas de agenda pendientes</span></article>
        @if($portalDashboard['show_financial_summary'])
            <article class="portal-kpi-card"><span class="portal-kpi-icon"><i class="fa-regular fa-credit-card"></i></span><strong>{{ $portalDashboard['financial']['vencidas'] }}</strong><span>Cuotas vencidas · <a href="{{ route('portal.account.index') }}">ver estado de cuenta</a></span></article>
        @endif
    </section>

    <section class="portal-section-card">
        <div class="portal-section-heading">
            <div><span class="section-kicker">AÑO ESCOLAR {{ $anioEscolarActivo?->anio ?? '—' }}</span><h2>{{ $portalDashboard['role'] === 'estudiante' ? 'Tu matrícula' : 'Estudiantes vinculados' }}</h2><p>Elige un estudiante para consultar su información del año activo.</p></div>
            <span class="portal-count">{{ $portalDashboard['students']->count() }} {{ $portalDashboard['students']->count() === 1 ? 'estudiante' : 'estudiantes' }}</span>
        </div>

        @forelse($portalDashboard['students'] as $child)
            @php($enrollment = $child->matriculas->first())
            <article class="portal-child-row">
                <div class="portal-child-avatar">{{ mb_strtoupper(mb_substr($child->nombres, 0, 1).mb_substr($child->apellido_paterno, 0, 1)) }}</div>
                <div class="portal-child-copy"><strong>{{ trim($child->nombres.' '.$child->apellido_paterno.' '.$child->apellido_materno) }}</strong><span>{{ $enrollment?->seccion?->grado?->nombre ?? 'Grado pendiente' }} · {{ $enrollment?->seccion?->nombre ?? 'Sección pendiente' }}</span></div>
                <div class="portal-child-actions">
                    @if($enrollment)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.grades.report', $enrollment->id) }}"><i class="fa-regular fa-file-lines"></i> Libreta</a>
                    @endif
                    <a class="btn btn-sm btn-primary" href="{{ route('portal.grades.index', ['estudiante_id' => $child->id]) }}">Ver notas <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </article>
        @empty
            <div class="portal-empty-state"><span><i class="fa-solid fa-user-graduate"></i></span><strong>Aún no hay una matrícula activa</strong><p>Cuando la institución registre la matrícula del año escolar, aparecerá aquí.</p></div>
        @endforelse
    </section>

    <section class="portal-quick-links" aria-label="Accesos rápidos">
        <a href="{{ route('portal.grades.index') }}"><span><i class="fa-solid fa-book-open"></i></span><strong>Notas y libreta</strong><small>Logros por competencia y período</small></a>
        <a class="{{ $planPermite('asistencia') ? '' : 'portal-link-locked' }}" href="{{ route('portal.attendance.index') }}" @unless($planPermite('asistencia')) data-feature-locked title="La asistencia del portal está disponible en Pro y Enterprise" @endunless><span><i class="fa-solid fa-calendar-check"></i></span><strong>Asistencia @unless($planPermite('asistencia'))<em>PRO</em>@endunless</strong><small>{{ $planPermite('asistencia') ? 'Resumen mensual y detalle diario' : 'Disponible en planes Pro y Enterprise' }}</small></a>
        @if($portalDashboard['role'] === 'padre_apoderado')
            <a class="{{ $planPermite('tesoreria') ? '' : 'portal-link-locked' }}" href="{{ route('portal.account.index') }}" @unless($planPermite('tesoreria')) data-feature-locked title="El estado de cuenta del portal está disponible en Pro y Enterprise" @endunless><span><i class="fa-regular fa-credit-card"></i></span><strong>Estado de cuenta @unless($planPermite('tesoreria'))<em>PRO</em>@endunless</strong><small>{{ $planPermite('tesoreria') ? 'Cuotas, pagos y comprobantes familiares' : 'Disponible en planes Pro y Enterprise' }}</small></a>
        @endif
    </section>
</div>
