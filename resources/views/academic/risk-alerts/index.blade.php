@extends('layouts.app')

@section('title', 'Alertas tempranas de riesgo')

@section('content')
    <div class="module-heading risk-heading">
        <div><div class="eyebrow"><span class="eyebrow-line"></span> ACADÉMICA <span class="eyebrow-dot">·</span> PREVENCIÓN TEMPRANA</div><h1>Alertas de <span class="heading-ampersand">riesgo</span></h1><p>Señales deterministas del año escolar {{ $year->anio }}. La revisión orienta el acompañamiento; no limita derechos ni servicios.</p></div>
        <button class="btn btn-primary app-primary-button" type="button" data-run-risk-scan data-endpoint="{{ $scanUrl }}"><i class="fa-solid fa-wand-magic-sparkles me-2"></i>Ejecutar escaneo determinista</button>
    </div>

    <div class="risk-kpi-grid">
        @foreach(['critico' => ['Crítico', 'fa-triangle-exclamation'], 'alto' => ['Alto', 'fa-arrow-trend-up'], 'medio' => ['Medio', 'fa-circle-exclamation'], 'bajo' => ['Bajo', 'fa-circle-info']] as $severity => [$label, $icon])
            <article class="risk-kpi risk-kpi-{{ $severity }}"><span><i class="fa-solid {{ $icon }}"></i>{{ $label }}</span><strong>{{ $counts[$severity] ?? 0 }}</strong><small>Alertas registradas en {{ $year->anio }}</small></article>
        @endforeach
    </div>

    <section class="module-panel risk-panel">
        <div class="risk-rules-note"><i class="fa-solid fa-diagram-project"></i><div><strong>Reglas activas</strong><span>Asistencia: 3+ faltas injustificadas · Académico: nivel C o promedio &lt; 11 · Financiero: cuota vencida.</span></div><span class="risk-origin-pill">Regla del sistema</span></div>
        <form class="risk-filter-bar" method="GET" action="{{ route('academic.risk-alerts.index') }}">
            <label class="form-field"><span>Severidad</span><select class="form-select" name="severidad"><option value="">Todas</option>@foreach(['critico' => 'Crítico', 'alto' => 'Alto', 'medio' => 'Medio', 'bajo' => 'Bajo'] as $key => $label)<option value="{{ $key }}" @selected(($filters['severidad'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label class="form-field"><span>Tipo de riesgo</span><select class="form-select" name="tipo_riesgo"><option value="">Todos</option>@foreach(['academico' => 'Académico', 'asistencia' => 'Asistencia', 'financiero_morosidad' => 'Morosidad', 'conductual' => 'Conductual', 'integral' => 'Integral'] as $key => $label)<option value="{{ $key }}" @selected(($filters['tipo_riesgo'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <label class="form-field"><span>Seguimiento</span><select class="form-select" name="estado_atencion"><option value="">Todos</option>@foreach(['pendiente' => 'Pendiente', 'en_seguimiento' => 'En seguimiento', 'resuelto' => 'Resuelto'] as $key => $label)<option value="{{ $key }}" @selected(($filters['estado_atencion'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></label>
            <div class="social-filter-actions"><button class="btn btn-outline-primary" type="submit"><i class="fa-solid fa-filter me-2"></i>Filtrar</button><a class="btn btn-light" href="{{ route('academic.risk-alerts.index') }}">Limpiar</a></div>
        </form>

        <div class="table-responsive"><table class="table align-middle risk-table"><thead><tr><th>Estudiante / sección</th><th>Riesgo detectado</th><th>Severidad</th><th>Puntaje</th><th>Seguimiento</th><th>Responsable</th><th></th></tr></thead><tbody>
            @forelse($alerts as $alert)
                <tr>
                    <td><strong>{{ $alert['estudiante'] }}</strong><small>{{ $alert['seccion'] }}</small></td>
                    <td><span class="risk-type-label">{{ \App\Support\SchoolLabels::value($alert['tipo_riesgo']) }}</span><small>{{ \App\Support\SchoolLabels::value($alert['origen_deteccion']) }}</small></td>
                    <td><span class="risk-severity risk-severity-{{ $alert['nivel_severidad'] }}">{{ ucfirst($alert['nivel_severidad']) }}</span></td>
                    <td><strong>{{ number_format($alert['puntaje_riesgo'], 0) }}</strong><span class="risk-score-suffix">/100</span></td>
                    <td><span class="risk-state-pill risk-state-{{ $alert['estado_atencion'] }}">{{ \App\Support\SchoolLabels::value($alert['estado_atencion']) }}</span></td>
                    <td>{{ $alert['responsable'] ?? 'Sin asignar' }}</td>
                    <td><button class="btn btn-sm btn-outline-primary" type="button" data-edit-risk data-id="{{ $alert['id'] }}" data-state="{{ $alert['estado_atencion'] }}" data-responsible="{{ $alert['responsable_atencion_id'] ?? '' }}" data-factors="{{ json_encode($alert['factores_detectados_json'] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}"><i class="fa-solid fa-list-check me-1"></i>Seguimiento</button></td>
                </tr>
            @empty
                <tr><td colspan="7"><div class="audit-empty"><i class="fa-solid fa-seedling"></i><strong>No hay alertas en este filtro</strong><span>Ejecuta el escaneo para evaluar las matrículas del año activo.</span></div></td></tr>
            @endforelse
        </tbody></table></div>
        @if($alerts->hasPages())<div class="social-pagination">{{ $alerts->links() }}</div>@endif
    </section>

    <div class="modal fade" id="riskFollowupModal" tabindex="-1" aria-labelledby="riskFollowupTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
        <div class="modal-header record-modal-header"><div><span class="section-kicker">ACOMPAÑAMIENTO INSTITUCIONAL</span><h2 class="modal-title" id="riskFollowupTitle">Actualizar seguimiento</h2><p class="mb-0">Asigna un responsable y registra el avance del caso.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-risk-form data-update-base="{{ $updateBase }}"><input type="hidden" name="alerta_id"><div class="modal-body"><div class="form-grid form-grid-2">
            <label class="form-field"><span>Estado de atención *</span><select class="form-select" name="estado_atencion" required>@foreach(['pendiente' => 'Pendiente', 'en_seguimiento' => 'En seguimiento', 'resuelto' => 'Resuelto'] as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></label>
            <label class="form-field"><span>Responsable</span><select class="form-select" name="responsable_atencion_id"><option value="">Sin asignar</option>@foreach($responsables as $person)<option value="{{ $person->id }}">{{ $person->nombres }} {{ $person->apellido_paterno }}</option>@endforeach</select></label>
        </div><div class="risk-factor-detail"><span class="section-kicker">FACTORES DETECTADOS</span><pre data-risk-factors></pre></div></div>
        <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-user-shield"></i> El seguimiento queda auditado.</span><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary app-primary-button" type="submit" data-risk-save><i class="fa-solid fa-check me-2"></i>Guardar seguimiento</button></div></form>
    </div></div></div>
@endsection

@push('scripts')
    <script src="{{ asset('js/risk/alerts.js') }}" defer></script>
@endpush
