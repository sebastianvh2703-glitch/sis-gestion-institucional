@extends('layouts.app')

@section('title', 'Matrículas')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@section('content')
    @php
        $availableSeats = (int) $sections->sum(fn ($section) => max(0, (int) $section->aforo_maximo - (int) $section->matriculas_ocupadas_count));
        $quotaReached = $student_limit !== null && $students_used >= $student_limit;
        $enrollmentBlockedReason = $students->isEmpty()
            ? 'No hay estudiantes disponibles para matricular este año. Registra un estudiante nuevo o revisa su matrícula actual.'
            : ($availableSeats < 1
                ? 'Todas las secciones activas alcanzaron su aforo. Amplía un aforo o habilita una vacante antes de matricular.'
                : ($quotaReached ? 'Se alcanzó el límite de estudiantes del plan. Cambia de plan o ajusta el límite contratado.' : null));
    @endphp
    <div class="module-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> ADMINISTRATIVA <span class="eyebrow-dot">·</span> {{ $anio_escolar?->anio ?? 'AÑO ESCOLAR' }}</div>
            <h1>Control de <span class="heading-ampersand">matrículas</span></h1>
            <p>Vacantes, cambios de sección y trazabilidad en un solo espacio.</p>
        </div>
        <div class="enrollment-create-action text-end">
            <button class="btn btn-primary app-primary-button" type="button" data-enrollment-create @disabled($enrollmentBlockedReason !== null) @if($enrollmentBlockedReason) aria-describedby="enrollment-create-note" title="{{ $enrollmentBlockedReason }}" @endif><i class="fa-solid fa-plus me-2"></i>Nueva matrícula</button>
            @if($enrollmentBlockedReason)
                <small class="d-block mt-2 text-body-secondary" id="enrollment-create-note"><i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>{{ $enrollmentBlockedReason }}</small>
            @endif
        </div>
    </div>

    <section class="enrollment-quota-card">
        <div class="quota-copy"><span class="quota-icon"><i class="fa-solid fa-gauge-high"></i></span><div><span class="section-kicker">USO DEL PLAN {{ mb_strtoupper($plan_name ?? 'SIN PLAN') }}</span><h2>Cuota de estudiantes</h2><p>{{ number_format($students_used) }} estudiantes activos en {{ $anio_escolar?->nombre ?? 'el año seleccionado' }}</p></div></div>
        <div class="quota-meter-wrap">
            @if($plan_name === null)<div class="quota-meter-label"><strong>Sin plan vigente</strong><span>Activa una suscripción para matricular</span></div>@elseif($student_limit === null)<div class="quota-meter-label"><strong>Sin límite configurado</strong><span>{{ number_format($students_used) }} estudiantes activos</span></div>@else<div class="quota-meter-label"><strong>{{ number_format($students_used) }} / {{ number_format($student_limit) }}</strong><span>{{ $quota_label }} ocupado</span></div>@endif
            <div class="progress quota-meter" role="progressbar" aria-label="Uso de cuota estudiantil" aria-valuenow="{{ number_format($quota_percent ?? 0, 2, '.', '') }}" aria-valuetext="{{ $quota_label ?? 'Sin límite configurado' }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar {{ ($quota_percent ?? 0) >= 90 ? 'quota-near-limit' : '' }}" style="width: {{ $quota_bar_width ?? 0 }}%"></div></div>
        </div>
        <div class="quota-plan-stamp"><span>{{ $plan_name ?? 'Plan' }}</span><small>VIGENTE</small></div>
    </section>

    <section class="module-summary-strip enrollment-summary-strip">
        <div><span class="summary-symbol summary-indigo"><i class="fa-solid fa-clipboard-check"></i></span><span><small>MATRÍCULAS ACTIVAS</small><strong>{{ number_format($enrollments->whereIn('estado', ['pre_matriculado', 'matriculado'])->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-green"><i class="fa-solid fa-chair"></i></span><span><small>SECCIONES ACTIVAS</small><strong>{{ number_format($sections->count()) }}</strong></span></div>
        <div><span class="summary-symbol summary-gold"><i class="fa-solid fa-door-open"></i></span><span><small>VACANTES DISPONIBLES</small><strong>{{ number_format($sections->sum(fn ($section) => max(0, (int) $section->aforo_maximo - (int) $section->matriculas_ocupadas_count))) }}</strong></span></div>
        <div class="summary-context"><i class="fa-solid fa-location-dot"></i> {{ $sede?->nombre ?? 'Sin sede activa' }}</div>
    </section>

    <section class="records-panel">
        <div class="records-toolbar enrollment-toolbar">
            <div><span class="section-kicker">PADRÓN DEL AÑO ESCOLAR</span><h2>Estudiantes matriculados</h2></div>
            <div class="enrollment-filters">
                <label><span>Nivel</span><select class="form-select" data-enrollment-filter="level"><option value="">Todos</option>@foreach($sections->pluck('grado.nivel.nombre')->unique()->filter() as $level)<option value="{{ $level }}">{{ $level }}</option>@endforeach</select></label>
                <label><span>Grado</span><select class="form-select" data-enrollment-filter="grade"><option value="">Todos</option>@foreach($sections->pluck('grado')->unique('id')->filter() as $grade)<option value="{{ $grade->id }}">{{ $grade->nombre }}</option>@endforeach</select></label>
                <label><span>Sección</span><select class="form-select" data-enrollment-filter="section"><option value="">Todas</option>@foreach($sections as $section)<option value="{{ $section->id }}">{{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select></label>
                <label><span>Estado</span><select class="form-select" data-enrollment-filter="state"><option value="">Todos</option><option value="pre_matriculado">Pre-matrícula</option><option value="matriculado">Matriculado</option><option value="retirado">Retirado</option><option value="trasladado_salida">Traslado externo</option></select></label>
            </div>
        </div>
        <div class="table-responsive records-table-wrap">
            <table class="table records-table align-middle" id="enrollmentsTable">
                <thead><tr><th>Estudiante</th><th>Nivel / grado</th><th>Sección y aforo</th><th>Fecha</th><th>Estado</th><th>Movimientos</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($enrollments as $enrollment)
                        @php($section = $enrollment->seccion)
                        @php($grade = $section?->grado)
                        @php($level = $grade?->nivel)
                        @php($occupied = (int) ($section?->matriculas_ocupadas_count ?? 0))
                        <tr data-level="{{ $level?->nombre }}" data-grade="{{ $grade?->id }}" data-section="{{ $section?->id }}" data-state="{{ $enrollment->estado }}">
                            <td><div class="person-cell"><span class="person-avatar person-avatar-blue">{{ mb_strtoupper(mb_substr($enrollment->estudiante?->nombres ?? '?', 0, 1).mb_substr($enrollment->estudiante?->apellido_paterno ?? '', 0, 1)) }}</span><span><strong>{{ trim(($enrollment->estudiante?->nombres ?? '').' '.($enrollment->estudiante?->apellido_paterno ?? '').' '.($enrollment->estudiante?->apellido_materno ?? '')) }}</strong><small>{{ $enrollment->estudiante?->tipo_documento }} {{ $enrollment->estudiante?->numero_documento }} · {{ $enrollment->codigo_matricula }}</small><span class="badge rounded-pill {{ (int) $enrollment->cuotas_impagas_count > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-success-subtle text-success' }} mt-1">{{ (int) $enrollment->cuotas_impagas_count > 0 ? 'Con deuda' : 'Al día' }}</span></span></div></td>
                            <td><span class="cell-primary">{{ $level?->nombre ?? '—' }}</span><small class="cell-muted">{{ $grade?->nombre ?? 'Sin grado' }}</small></td>
                            <td><div class="occupancy-cell"><div><strong>{{ $section?->nombre ?? 'Sin sección' }}</strong><span>{{ $occupied }} / {{ $section?->aforo_maximo ?? 0 }}</span></div><div class="occupancy-track"><span style="width: {{ $section?->aforo_maximo ? min(100, (int) round($occupied / $section->aforo_maximo * 100)) : 0 }}%"></span></div></div></td>
                            <td><span class="cell-primary">{{ $enrollment->fecha_matricula?->format('d/m/Y') }}</span><small class="cell-muted">{{ \App\Support\SchoolLabels::value($enrollment->tipo_matricula) }}</small></td>
                            <td><span class="status-badge status-{{ $enrollment->estado }}"><i class="fa-solid fa-circle"></i>{{ \App\Support\SchoolLabels::value($enrollment->estado) }}</span></td>
                            <td><span class="movement-count"><i class="fa-solid fa-arrow-right-arrow-left"></i>{{ $enrollment->movimientos_count }}</span></td>
                            <td><div class="row-actions"><button class="table-action" type="button" title="Ver historial" aria-label="Ver historial" data-enrollment-history data-endpoint="{{ $resourceBase }}/{{ $enrollment->id }}"><i class="fa-solid fa-clock-rotate-left"></i></button>@if(in_array($enrollment->estado, ['pre_matriculado', 'matriculado'], true))<button class="table-action" type="button" title="Registrar movimiento" aria-label="Registrar movimiento" data-enrollment-move data-endpoint="{{ $resourceBase }}/{{ $enrollment->id }}/movimientos" data-name="{{ trim(($enrollment->estudiante?->nombres ?? '').' '.($enrollment->estudiante?->apellido_paterno ?? '')) }}" data-grade="{{ $grade?->id }}" data-section="{{ $section?->id }}"><i class="fa-solid fa-arrow-right-arrow-left"></i></button>@endif</div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="enrollmentCreateModal" tabindex="-1" aria-labelledby="enrollmentCreateTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">AÑO ESCOLAR {{ $anio_escolar?->anio }}</span><h2 class="modal-title" id="enrollmentCreateTitle">Registrar matrícula</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-enrollment-form data-resource-base="{{ $resourceBase }}" novalidate>
                <div class="modal-body">
                    <div class="enrollment-context-note"><i class="fa-solid fa-location-dot"></i><span>{{ $sede?->nombre }} <b>·</b> {{ $anio_escolar?->nombre }}</span><small>La vacante se confirma al guardar.</small></div>
                    <div class="form-grid form-grid-2 mt-4">
                        <label class="form-field form-field-wide"><span>Estudiante *</span><select class="form-select" name="estudiante_id" required><option value="">Selecciona un estudiante sin matrícula en este año</option>@foreach($students as $student)<option value="{{ $student->id }}">{{ $student->apellido_paterno }} {{ $student->apellido_materno }} {{ $student->nombres }} · {{ $student->tipo_documento }} {{ $student->numero_documento }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
                        <label class="form-field form-field-wide"><span>Sección con vacante *</span><select class="form-select" name="seccion_id" required><option value="">Selecciona sección</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-grade="{{ $section->grado_id }}" data-level="{{ $section->grado?->nivel?->nombre }}" data-occupied="{{ $section->matriculas_ocupadas_count }}" data-capacity="{{ $section->aforo_maximo }}" @disabled((int) $section->matriculas_ocupadas_count >= (int) $section->aforo_maximo)>{{ $section->grado?->nivel?->nombre }} · {{ $section->grado?->nombre }} · {{ $section->nombre }} ({{ $section->matriculas_ocupadas_count }}/{{ $section->aforo_maximo }})</option>@endforeach</select><span class="invalid-feedback"></span></label>
                        <label class="form-field"><span>Fecha de matrícula *</span><input class="form-control" type="date" name="fecha_matricula" value="{{ now()->toDateString() }}" required><span class="invalid-feedback"></span></label>
                        <label class="form-field"><span>Tipo de matrícula *</span><select class="form-select" name="tipo_matricula"><option value="regular">Regular</option><option value="traslado_ingreso">Traslado de ingreso</option><option value="reincorporacion">Reincorporación</option></select><span class="invalid-feedback"></span></label>
                        <label class="form-field"><span>Condición *</span><select class="form-select" name="condicion"><option value="ingreso_nuevo">Ingreso nuevo</option><option value="promovido">Promovido</option><option value="repitente">Repitente</option></select><span class="invalid-feedback"></span></label>
                        <label class="form-field"><span>Estado inicial *</span><select class="form-select" name="estado"><option value="matriculado">Matriculado</option><option value="pre_matriculado">Pre-matrícula</option></select><span class="invalid-feedback"></span></label>
                        <label class="form-field form-field-wide"><span>Observaciones</span><textarea class="form-control" name="observaciones" rows="3" maxlength="10000"></textarea><span class="invalid-feedback"></span></label>
                    </div>
                </div>
                <div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-lock"></i> El límite del plan y el aforo se validan al confirmar.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-enrollment-submit><i class="fa-solid fa-check me-2"></i>Confirmar matrícula</button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="enrollmentMoveModal" tabindex="-1" aria-labelledby="enrollmentMoveTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
            <div class="modal-header record-modal-header"><div><span class="section-kicker">TRAZABILIDAD ACADÉMICA</span><h2 class="modal-title" id="enrollmentMoveTitle">Movimiento de matrícula</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-movement-form novalidate>
                <div class="modal-body">
                    <div class="movement-student-chip"><i class="fa-solid fa-user-graduate"></i><span data-movement-student></span></div>
                    <div class="form-grid form-grid-2 mt-4">
                        <label class="form-field"><span>Tipo de movimiento *</span><select class="form-select" name="tipo_movimiento"><option value="cambio_seccion">Cambio de sección</option><option value="retiro">Retiro</option><option value="traslado_externo">Traslado externo</option></select><span class="invalid-feedback"></span></label>
                        <label class="form-field" data-destination-wrap><span>Sección destino *</span><select class="form-select" name="seccion_destino_id"><option value="">Selecciona destino</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-grade="{{ $section->grado_id }}" data-occupied="{{ $section->matriculas_ocupadas_count }}" data-capacity="{{ $section->aforo_maximo }}">{{ $section->grado?->nivel?->nombre }} · {{ $section->grado?->nombre }} · {{ $section->nombre }} ({{ $section->matriculas_ocupadas_count }}/{{ $section->aforo_maximo }})</option>@endforeach</select><span class="invalid-feedback"></span></label>
                        <label class="form-field"><span>Fecha efectiva *</span><input class="form-control" type="date" name="fecha_efectiva" value="{{ now()->toDateString() }}"><span class="invalid-feedback"></span></label>
                        <label class="form-field form-field-wide"><span>Motivo *</span><textarea class="form-control" name="motivo" rows="3" maxlength="10000" placeholder="Describe el motivo del movimiento."></textarea><span class="invalid-feedback"></span></label>
                    </div>
                    <div class="movement-critical-note"><i class="fa-solid fa-triangle-exclamation"></i><span>El retiro y el traslado externo cierran la matrícula y liberan la vacante del estudiante.</span></div>
                </div>
                <div class="modal-footer record-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-movement-submit><i class="fa-solid fa-arrow-right-arrow-left me-2"></i>Registrar movimiento</button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="enrollmentHistoryModal" tabindex="-1" aria-labelledby="enrollmentHistoryTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content record-modal"><div class="modal-header record-modal-header"><div><span class="section-kicker">BITÁCORA DE MATRÍCULA</span><h2 class="modal-title" id="enrollmentHistoryTitle">Historial de movimientos</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div><div class="modal-body"><div data-history-content class="movement-timeline"></div></div></div></div></div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/enrollment/enrollments.js') }}" defer></script>
@endpush
