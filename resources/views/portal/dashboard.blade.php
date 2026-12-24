<div class="portal-page portal-dashboard">
    <x-ui.page-header
        :title="'Hola, '.(auth()->user()->nombres ?: auth()->user()->name)"
        description="Un resumen claro de tus aprendizajes y comunicaciones."
        :eyebrow="now()->format('d/m/Y').' · MI PORTAL'"
        class="portal-heading"
    >
        <x-slot:actions>
            <span class="portal-year-chip"><i class="fa-regular fa-calendar" aria-hidden="true"></i> {{ $anioEscolarActivo?->nombre ?? 'Sin año escolar activo' }}</span>
        </x-slot:actions>
    </x-ui.page-header>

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
        <x-ui.stat-card label="{{ $portalDashboard['role'] === 'estudiante' ? 'Matrícula activa' : 'Hijos en el año activo' }}" :value="number_format($portalDashboard['students']->count())" icon="fa-solid fa-children" hint="Año escolar seleccionado" class="portal-stat-card tabular-nums" />
        <x-ui.stat-card label="Asistencia de los últimos 30 días" :value="$portalDashboard['attendance_percent'] === null ? '—' : $portalDashboard['attendance_percent'].'%'" icon="fa-solid fa-chart-line" hint="Registros de presencia" class="portal-stat-card tabular-nums" />
        <x-ui.stat-card label="Lecturas de agenda pendientes" :value="number_format($portalDashboard['pending_agenda'])" icon="fa-regular fa-pen-to-square" hint="Comunicaciones por revisar" class="portal-stat-card tabular-nums" />
        @if($portalDashboard['show_financial_summary'])
            <x-ui.stat-card label="Cuotas vencidas" :value="number_format($portalDashboard['financial']['vencidas'])" icon="fa-regular fa-credit-card" hint="Revisar el estado de cuenta" class="portal-stat-card tabular-nums" />
            <a class="portal-finance-link" href="{{ route('portal.account.index') }}">Ver estado de cuenta</a>
        @endif
    </section>

    <section class="portal-section-card">
        <div class="portal-section-heading">
            <div><span class="section-kicker">AÑO ESCOLAR {{ $anioEscolarActivo?->anio ?? '—' }}</span><h2>{{ $portalDashboard['role'] === 'estudiante' ? 'Tu matrícula' : 'Estudiantes vinculados' }}</h2><p>Elige un estudiante para consultar su información del año activo.</p></div>
            <span class="portal-count">{{ $portalDashboard['students']->count() }} {{ $portalDashboard['students']->count() === 1 ? 'estudiante' : 'estudiantes' }}</span>
        </div>

        @if($portalDashboard['role'] === 'padre_apoderado' && $portalDashboard['students']->count() > 1)
            <form class="portal-student-switcher" method="GET" action="{{ route('portal.grades.index') }}" data-submit-on-change>
                <label for="portalStudent">Consultar estudiante</label>
                <select class="form-select" id="portalStudent" name="estudiante_id">
                    @foreach($portalDashboard['students'] as $option)
                        <option value="{{ $option->id }}">{{ trim($option->nombres.' '.$option->apellido_paterno.' '.$option->apellido_materno) }} · {{ $option->matriculas->first()?->seccion?->grado?->nombre ?? 'Grado pendiente' }} {{ $option->matriculas->first()?->seccion?->nombre ?? '' }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit">Ver información</button>
            </form>
        @endif

        @forelse($portalDashboard['students'] as $child)
            @php($enrollment = $child->matriculas->first())
            <article class="portal-child-row">
                <div class="portal-child-avatar">{{ mb_strtoupper(mb_substr($child->nombres, 0, 1).mb_substr($child->apellido_paterno, 0, 1)) }}</div>
                <div class="portal-child-copy"><strong>{{ trim($child->nombres.' '.$child->apellido_paterno.' '.$child->apellido_materno) }}</strong><span>{{ $enrollment?->seccion?->grado?->nombre ?? 'Grado pendiente' }} · {{ $enrollment?->seccion?->nombre ?? 'Sección pendiente' }}</span></div>
                @if($enrollment)
                    @php($enrollmentVariant = match($enrollment->estado){'matriculado'=>'success','pre_matriculado'=>'info','retirado','trasladado_salida'=>'neutral',default=>'warning'})
                    <x-ui.badge :variant="$enrollmentVariant" class="portal-enrollment-status">{{ \App\Support\SchoolLabels::value($enrollment->estado) }}</x-ui.badge>
                @endif
                <div class="portal-child-actions">
                    @if($enrollment)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('portal.grades.report', $enrollment->id) }}"><i class="fa-regular fa-file-lines"></i> Libreta</a>
                    @endif
                    <a class="btn btn-sm btn-primary" href="{{ route('portal.grades.index', ['estudiante_id' => $child->id]) }}">Ver notas <i class="fa-solid fa-arrow-right"></i></a>
                </div>
            </article>
        @empty
            <x-ui.empty-state title="Aún no hay una matrícula activa" description="Cuando la institución registre la matrícula del año escolar, aparecerá aquí." icon="fa-solid fa-user-graduate" class="portal-empty-state" />
        @endforelse
    </section>

    <section class="portal-quick-links" aria-label="Accesos rápidos">
        <a href="{{ route('portal.grades.index') }}"><span><i class="fa-solid fa-book-open"></i></span><strong>Notas y libreta</strong><small>Logros por competencia y período</small></a>
        <a class="{{ $planPermite('asistencia') ? '' : 'portal-link-locked' }}" href="{{ route('portal.attendance.index') }}" @unless($planPermite('asistencia')) data-feature-locked title="La asistencia del portal está disponible en Pro y Enterprise" @endunless><span><i class="fa-solid fa-calendar-check"></i></span><strong>Asistencia @unless($planPermite('asistencia'))<em>PRO</em>@endunless</strong><small>{{ $planPermite('asistencia') ? 'Resumen mensual y detalle diario' : 'Disponible en planes Pro y Enterprise' }}</small></a>
        @if($portalDashboard['role'] === 'padre_apoderado')
            <a class="{{ $planPermite('tesoreria') ? '' : 'portal-link-locked' }}" href="{{ route('portal.account.index') }}" @unless($planPermite('tesoreria')) data-feature-locked title="El estado de cuenta del portal está disponible en Pro y Enterprise" @endunless><span><i class="fa-regular fa-credit-card"></i></span><strong>Estado de cuenta @unless($planPermite('tesoreria'))<em>PRO</em>@endunless</strong><small>{{ $planPermite('tesoreria') ? 'Cuotas, pagos y comprobantes familiares' : 'Disponible en planes Pro y Enterprise' }}</small></a>
        @endif
        @if($institucion)
            @can('social.viewCommunications', $institucion)
                <a href="{{ route('social.communications.index') }}"><span><i class="fa-regular fa-newspaper"></i></span><strong>Comunicados y noticias</strong><small>Avisos de la comunidad educativa</small></a>
            @endcan
        @endif
    </section>
</div>
