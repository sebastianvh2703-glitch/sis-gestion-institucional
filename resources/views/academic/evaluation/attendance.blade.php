@extends('layouts.app')

@section('title', 'Asistencia diaria')

@section('content')
    <div class="module-heading">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> ACADÉMICA <span class="eyebrow-dot">·</span> AÑO {{ $current_year }}</div>
            <h1>Asistencia <span class="heading-ampersand">diaria</span></h1>
            <p>Un registro claro, rápido y trazable para cada sección del colegio.</p>
        </div>
        <span class="attendance-plan-stamp"><i class="fa-solid fa-shield-halved"></i> Módulo incluido en {{ $suscripcionActiva?->plan?->nombre ?? 'tu plan' }}</span>
    </div>

    <section class="attendance-workspace" data-attendance-workspace data-general-attendance="{{ $can_general_attendance ? 'true' : 'false' }}" data-assignments-url="{{ $assignmentsUrl }}" data-roster-url="{{ $rosterUrl }}" data-save-url="{{ $saveUrl }}">
        <div class="attendance-context-panel">
            <div class="attendance-context-heading"><span class="attendance-calendar-icon"><i class="fa-regular fa-calendar-check"></i></span><div><span class="section-kicker">CONTROL DE ASISTENCIA</span><strong>Pase de lista</strong></div></div>
            <div class="attendance-selectors">
                <label class="form-field"><span>Fecha de registro</span><input type="date" class="form-control" data-attendance-date value="{{ $date }}" max="{{ $date }}"></label>
                <label class="form-field"><span>Sección</span><select class="form-select" data-attendance-section><option value="">Selecciona sección</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-level="{{ $section->grado?->nivel?->nombre }}">{{ $section->grado?->nivel?->nombre }} · {{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select></label>
                <label class="form-field"><span>Curso / docente <small>opcional</small></span><select class="form-select" data-attendance-assignment disabled><option value="" @disabled(!$can_general_attendance)>{{ $can_general_attendance ? 'Asistencia general de ingreso' : 'Selecciona un curso asignado' }}</option></select></label>
                <button class="btn btn-primary app-primary-button attendance-load-button" type="button" data-attendance-load disabled><i class="fa-solid fa-clipboard-list me-2"></i>Cargar lista</button>
            </div>
            <p class="attendance-scope-note"><i class="fa-solid fa-circle-info"></i> Sin curso registra ingreso general; al elegir un curso, el control se limita a esa asignación docente.</p>
        </div>

        <section class="attendance-list-panel" data-attendance-panel hidden>
            <header class="attendance-list-heading"><div><span class="section-kicker">LISTA DEL DÍA</span><h2 data-attendance-title></h2><p data-attendance-subtitle></p></div><div class="attendance-list-actions"><span class="attendance-count" data-attendance-count></span><button type="button" class="btn btn-outline-success btn-sm" data-mark-all><i class="fa-solid fa-check-double me-1"></i>Marcar todos presentes</button></div></header>
            <div class="attendance-legend"><span><i class="legend-present"></i>Presente</span><span><i class="legend-late"></i>Tardanza</span><span><i class="legend-absent"></i>Falta</span><span><i class="legend-justified"></i>Justificada</span></div>
            <div class="attendance-student-list" data-attendance-students></div>
            <footer class="attendance-footer"><span><i class="fa-solid fa-clock-rotate-left"></i> Cada guardado conserva usuario y fecha de actualización.</span><button type="button" class="btn btn-primary app-primary-button" data-attendance-save disabled><i class="fa-solid fa-cloud-arrow-up me-2"></i>Guardar asistencia</button></footer>
        </section>

        <div class="grade-empty-state attendance-empty" data-attendance-empty><span class="grade-empty-art attendance-empty-art"><i class="fa-regular fa-calendar-check"></i><i class="fa-solid fa-check"></i></span><span class="section-kicker">PASE DE LISTA PREPARADO</span><h2>Elige fecha y sección</h2><p>Marca cada estado con un toque y guarda el registro diario de asistencia.</p></div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/evaluation/attendance.js') }}" defer></script>
@endpush
