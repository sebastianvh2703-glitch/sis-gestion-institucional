@extends('layouts.app')

@section('title', 'Analítica avanzada')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/analytics.css') }}">
@endpush

@section('content')
    @php($selected = $filterOptions['selected'])
    <div class="analytics-page" data-analytics-page data-data-url="{{ $dataUrl }}" data-export-url="{{ $exportUrl }}">
        <x-ui.page-header
            title="Analítica avanzada"
            description="Una lectura ejecutiva del aprendizaje, la asistencia y la sostenibilidad de tu comunidad educativa."
            eyebrow="INSTITUCIONAL · INTELIGENCIA ESCOLAR"
            class="analytics-heading"
        >
            <x-slot:actions>
                <div class="analytics-heading-meta">
                    <x-ui.badge variant="info" class="analytics-live">Datos agregados</x-ui.badge>
                <a class="btn btn-outline-primary analytics-export" href="{{ $exportUrl }}" data-analytics-export>
                    <i class="fa-solid fa-file-csv me-2"></i>Exportar CSV
                </a>
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        <form class="analytics-filter-panel" data-analytics-filters action="{{ route('analytics.index') }}" method="GET">
            <div class="analytics-filter-intro"><span class="analytics-filter-icon"><i class="fa-solid fa-sliders"></i></span><div><strong>Explorar indicadores</strong><small>Los filtros se aplican a los cuatro tableros.</small></div></div>
            <label class="form-field"><span>Sede</span><select class="form-select" name="sede_id" data-filter-site><option value="" @selected($selected['sede_id'] === null)>Todas las sedes</option>@foreach($filterOptions['sites'] as $siteOption)<option value="{{ $siteOption['id'] }}" @selected($selected['sede_id'] === $siteOption['id'])>{{ $siteOption['name'] }}</option>@endforeach</select></label>
            <label class="form-field"><span>Año escolar</span><select class="form-select" name="anio_escolar_id" data-filter-year required>@foreach($filterOptions['years'] as $yearOption)<option value="{{ $yearOption['id'] }}" @selected($selected['anio_escolar_id'] === $yearOption['id'])>{{ $yearOption['name'] }}</option>@endforeach</select></label>
            <label class="form-field"><span>Período</span><select class="form-select" name="periodo_id" data-filter-period><option value="" @selected($selected['periodo_id'] === null)>Todo el año</option>@foreach($filterOptions['periods'] as $periodOption)<option value="{{ $periodOption['id'] }}" data-year-id="{{ $periodOption['year_id'] }}" @selected($selected['periodo_id'] === $periodOption['id'])>{{ $periodOption['name'] }}</option>@endforeach</select></label>
            <label class="form-field"><span>Nivel educativo</span><select class="form-select" name="nivel_id" data-filter-level><option value="" @selected($selected['nivel_id'] === null)>Todos los niveles</option>@foreach($filterOptions['levels'] as $levelOption)<option value="{{ $levelOption['id'] }}" data-site-id="{{ $levelOption['sede_id'] }}" @selected($selected['nivel_id'] === $levelOption['id'])>{{ $levelOption['label'] }}</option>@endforeach</select></label>
            <button class="btn btn-primary app-primary-button analytics-apply" type="submit" data-analytics-apply><i class="fa-solid fa-arrow-right me-2"></i>Actualizar</button>
        </form>

        <div class="analytics-status" role="status" aria-live="polite" data-analytics-status><span class="analytics-status-dot"></span><span>Preparando indicadores…</span></div>

        <section class="analytics-kpi-grid" aria-label="Indicadores principales">
            <x-ui.stat-card label="Resultados de competencia" value="—" icon="fa-solid fa-book-open-reader" hint="Distribución de logros EBR" :valueAttributes="['data-kpi' => 'academic-results']" :hintAttributes="['data-kpi-note' => 'academic']" class="analytics-kpi analytics-kpi-academic" />
            <x-ui.stat-card label="Asistencias presentes" value="—" icon="fa-solid fa-calendar-check" hint="Puntualidad y faltas injustificadas" :valueAttributes="['data-kpi' => 'attendance-rate']" :hintAttributes="['data-kpi-note' => 'attendance']" class="analytics-kpi analytics-kpi-attendance" />
            <x-ui.stat-card label="Recaudado aplicado" value="—" icon="fa-solid fa-wallet" hint="Recaudación vs. vencido" :valueAttributes="['data-kpi' => 'collected']" :hintAttributes="['data-kpi-note' => 'finance']" class="analytics-kpi analytics-kpi-finance" />
            <x-ui.stat-card label="Vacantes disponibles" value="—" icon="fa-solid fa-people-group" hint="Aforo por sección" :valueAttributes="['data-kpi' => 'vacancies']" :hintAttributes="['data-kpi-note' => 'capacity']" class="analytics-kpi analytics-kpi-capacity" />
        </section>

        <section class="analytics-block" aria-labelledby="analyticsAcademicTitle">
            <div class="analytics-block-heading"><span class="analytics-block-index">01</span><div><span class="section-kicker">APRENDIZAJE</span><h2 id="analyticsAcademicTitle">Rendimiento académico EBR</h2><p>Logros por competencia, evolución de períodos y áreas que requieren acompañamiento.</p></div></div>
            <div class="analytics-chart-grid analytics-academic-grid">
                <article class="analytics-panel analytics-chart-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">DISTRIBUCIÓN</span><h3>Logros consolidados</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-chart-pie"></i></span></div><div class="analytics-chart-wrap analytics-chart-doughnut" data-chart-wrap="academic-distribution"><canvas id="academicDistributionChart" aria-label="Distribución de logros AD, A, B y C"></canvas><x-ui.empty-state title="Sin resultados de evaluación" description="Prueba otro período o año escolar." icon="fa-solid fa-chart-simple" class="analytics-empty" data-empty="academic-distribution" hidden /></div><div class="analytics-legend" data-legend="academic"></div></article>
                <article class="analytics-panel analytics-chart-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">EVOLUCIÓN</span><h3>Logros en inicio</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-arrow-trend-down"></i></span></div><div class="analytics-chart-wrap" data-chart-wrap="academic-evolution"><canvas id="academicEvolutionChart" aria-label="Porcentaje de logros en inicio por período"></canvas><x-ui.empty-state title="Sin períodos con datos" description="Los resultados aparecerán al consolidar calificaciones." icon="fa-solid fa-chart-line" class="analytics-empty" data-empty="academic-evolution" hidden /></div><p class="analytics-chart-caption">Porcentaje de resultados en nivel C o menor a 11.</p></article>
                <article class="analytics-panel analytics-table-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">FOCO PEDAGÓGICO</span><h3>Áreas críticas</h3></div><span class="analytics-count-badge" data-count="critical-areas">0 áreas</span></div><x-ui.table-shell density="compact" class="analytics-table-shell"><div class="analytics-table-wrap table-responsive"><table class="table analytics-table"><thead><tr><th>Nivel · área curricular</th><th>En inicio</th><th>Casos</th></tr></thead><tbody data-table="critical-areas"></tbody></table><x-ui.empty-state title="No hay áreas para mostrar" description="No se encontraron resultados en este filtro." icon="fa-regular fa-circle-check" class="analytics-empty analytics-empty-inline" data-empty="critical-areas" hidden /></div></x-ui.table-shell></article>
            </div>
        </section>

        <section class="analytics-block" aria-labelledby="analyticsAttendanceTitle">
            <div class="analytics-block-heading"><span class="analytics-block-index">02</span><div><span class="section-kicker">PRESENCIA</span><h2 id="analyticsAttendanceTitle">Asistencia y puntualidad</h2><p>Seguimiento de registros del período y secciones con mayor inasistencia injustificada.</p></div></div>
            <div class="analytics-chart-grid analytics-attendance-grid">
                <article class="analytics-panel analytics-chart-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">TENDENCIA MENSUAL</span><h3>Registros de asistencia</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-chart-column"></i></span></div><div class="analytics-chart-wrap" data-chart-wrap="attendance-monthly"><canvas id="attendanceMonthlyChart" aria-label="Asistencias presentes, tardanzas y faltas por mes"></canvas><x-ui.empty-state title="Sin registros de asistencia" description="La actividad aparecerá al registrar asistencia diaria." icon="fa-regular fa-calendar-xmark" class="analytics-empty" data-empty="attendance-monthly" hidden /></div><div class="analytics-legend" data-legend="attendance"></div></article>
                <article class="analytics-panel analytics-table-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">ACOMPAÑAMIENTO</span><h3>Ausentismo por sección</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-people-roof"></i></span></div><x-ui.table-shell density="compact" class="analytics-table-shell"><div class="analytics-table-wrap table-responsive"><table class="table analytics-table"><thead><tr><th>Nivel / grado</th><th>Sección</th><th>Faltas</th><th>Tasa</th></tr></thead><tbody data-table="attendance-sections"></tbody></table><x-ui.empty-state title="Sin faltas registradas" description="No hay secciones con datos para este filtro." icon="fa-regular fa-face-smile" class="analytics-empty analytics-empty-inline" data-empty="attendance-sections" hidden /></div></x-ui.table-shell></article>
            </div>
        </section>

        <section class="analytics-block" aria-labelledby="analyticsFinanceTitle">
            <div class="analytics-block-heading"><span class="analytics-block-index">03</span><div><span class="section-kicker">SOSTENIBILIDAD</span><h2 id="analyticsFinanceTitle">Salud financiera y tesorería</h2><p>Recaudación aplicada, deuda vencida, antigüedad de saldos y egresos registrados.</p></div></div>
            <div class="analytics-finance-kpis">
                <div><span>Proyectado</span><strong data-finance="projected">S/ 0.00</strong></div>
                <div><span>Vencido pendiente</span><strong data-finance="overdue">S/ 0.00</strong></div>
                <div><span>Egresos registrados</span><strong data-finance="expenses">S/ 0.00</strong></div>
                <div><span>Neto recaudado − egresos</span><strong data-finance="net">S/ 0.00</strong></div>
            </div>
            @if($filterOptions['selected']['nivel_id'] !== null)
                <p class="analytics-finance-note"><i class="fa-solid fa-circle-info"></i> Los egresos se registran por sede, no por nivel; el neto mostrado es referencial para este filtro.</p>
            @else
                <p class="analytics-finance-note"><i class="fa-solid fa-circle-info"></i> Los egresos corresponden a la sede y año seleccionados.</p>
            @endif
            <div class="analytics-chart-grid analytics-finance-grid">
                <article class="analytics-panel analytics-chart-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">FLUJO DEL AÑO</span><h3>Proyectado, recaudado y vencido</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-money-bill-trend-up"></i></span></div><div class="analytics-chart-wrap" data-chart-wrap="finance-summary"><canvas id="financeSummaryChart" aria-label="Comparativo financiero en soles"></canvas><x-ui.empty-state title="Sin movimientos financieros" description="No hay cuotas para este filtro." icon="fa-solid fa-coins" class="analytics-empty" data-empty="finance-summary" hidden /></div></article>
                <article class="analytics-panel analytics-chart-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">ANTIGÜEDAD DE SALDOS</span><h3>Deuda vencida</h3></div><span class="analytics-panel-mark"><i class="fa-regular fa-clock"></i></span></div><div class="analytics-chart-wrap" data-chart-wrap="finance-aging"><canvas id="financeAgingChart" aria-label="Antigüedad de la deuda vencida"></canvas><x-ui.empty-state title="Sin deuda vencida" description="Las cuotas al día no aparecen en este gráfico." icon="fa-regular fa-circle-check" class="analytics-empty" data-empty="finance-aging" hidden /></div></article>
                <article class="analytics-panel analytics-table-panel analytics-finance-level-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">MOROSIDAD</span><h3>Por nivel y grado</h3></div><span class="analytics-count-badge" data-count="finance-levels">0 grados</span></div><x-ui.table-shell density="compact" class="analytics-table-shell"><div class="analytics-table-wrap table-responsive"><table class="table analytics-table"><thead><tr><th>Nivel / grado</th><th>Cuotas vencidas</th><th>Saldo</th><th>Tasa</th></tr></thead><tbody data-table="finance-levels"></tbody></table><x-ui.empty-state title="Sin cuotas emitidas" description="No hay cuentas por cobrar en este filtro." icon="fa-solid fa-coins" class="analytics-empty analytics-empty-inline" data-empty="finance-levels" hidden /></div></x-ui.table-shell></article>
            </div>
        </section>

        <section class="analytics-block" aria-labelledby="analyticsCommitmentTitle">
            <div class="analytics-block-heading"><span class="analytics-block-index">04</span><div><span class="section-kicker">COMUNIDAD</span><h2 id="analyticsCommitmentTitle">Matrícula, compromiso y riesgo</h2><p>Capacidad de las aulas, participación familiar y señales tempranas de acompañamiento.</p></div></div>
            <div class="analytics-chart-grid analytics-commitment-grid">
                <article class="analytics-panel analytics-table-panel analytics-occupancy-panel"><div class="analytics-panel-heading"><div><span class="section-kicker">CAPACIDAD EBR</span><h3>Ocupación por sección</h3></div><span class="analytics-count-badge" data-count="occupancy">0 secciones</span></div><x-ui.table-shell density="compact" class="analytics-table-shell"><div class="analytics-table-wrap table-responsive"><table class="table analytics-table"><thead><tr><th>Nivel / grado</th><th>Sección</th><th>Ocupadas</th><th>Libres</th><th>Aforo</th></tr></thead><tbody data-table="occupancy"></tbody></table><x-ui.empty-state title="Sin secciones configuradas" description="Agrega secciones para revisar la capacidad." icon="fa-solid fa-school" class="analytics-empty analytics-empty-inline" data-empty="occupancy" hidden /></div></x-ui.table-shell></article>
                <article class="analytics-panel analytics-commitment-card"><div class="analytics-panel-heading"><div><span class="section-kicker">AGENDA DIGITAL</span><h3>Firmas de lectura</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-file-signature"></i></span></div><div class="analytics-signature-number"><strong data-signatures-rate>0%</strong><span>lecturas firmadas</span></div><div class="progress analytics-signature-progress" role="progressbar" aria-label="Porcentaje de firmas de lectura" aria-valuemin="0" aria-valuemax="100" data-signatures-progress><div class="progress-bar" data-signatures-progress-bar></div></div><div class="analytics-signature-meta"><span><strong data-signatures-signed>0</strong> firmadas</span><span><strong data-signatures-pending>0</strong> pendientes</span></div><p class="analytics-card-footnote">Eventos que solicitaron firma de lectura a la familia.</p></article>
                <article class="analytics-panel analytics-risk-card" data-risk-card><div class="analytics-panel-heading"><div><span class="section-kicker">PREVENCIÓN TEMPRANA</span><h3>Alertas de riesgo</h3></div><span class="analytics-panel-mark"><i class="fa-solid fa-shield-heart"></i></span></div><div data-risk-enabled hidden><strong class="analytics-risk-total" data-risk-total>0</strong><span class="analytics-risk-caption">alertas en seguimiento</span><div class="analytics-risk-chips" data-risk-chips></div><a class="analytics-risk-link" href="{{ route('academic.risk-alerts.index') }}">Abrir panel de alertas <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i></a></div><div class="analytics-risk-upgrade" data-risk-upgrade hidden><span class="analytics-enterprise-pill">ENTERPRISE</span><strong>Prevención temprana ampliada</strong><p>El resumen de alertas deterministas forma parte del plan Enterprise. El resto de la analítica sigue disponible.</p><span class="analytics-risk-note">Contacta a Dirección para consultar una mejora de plan.</span></div></article>
            </div>
        </section>
        <footer class="analytics-footer"><i class="fa-solid fa-lock"></i><span>Indicadores agregados de la institución activa. Los filtros no consultan información de otros colegios.</span><span data-analytics-updated></span></footer>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/chart.js/4.6.1/chart.umd.min.js') }}" defer></script>
    <script src="{{ asset('js/analytics/dashboard.js') }}" defer></script>
@endpush
