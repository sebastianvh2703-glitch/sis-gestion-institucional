@extends('layouts.app')

@section('title', 'Registro de calificaciones')

@section('content')
    <div class="ui-academic ui-grade-screen">
    <x-ui.page-header title="Registro de calificaciones" :description="'Una grilla ágil y segura para acompañar el progreso de cada competencia · año '.$current_year.'.'" eyebrow="Académica · Evaluación">
        <x-slot:actions><div class="grade-keyboard-hint"><span><kbd>Enter</kbd> ↓</span><span><kbd>Tab</kbd> →</span><span><kbd>Ctrl</kbd> + <kbd>V</kbd> pegar desde Excel</span></div></x-slot:actions>
    </x-ui.page-header>

    <section class="grade-workspace" data-grade-workspace data-assignments-url="{{ $assignmentsUrl }}" data-matrix-url="{{ $matrixUrl }}" data-save-url="{{ $saveUrl }}">
        <div class="grade-context-panel">
            <div class="grade-context-heading"><span class="grade-context-mark"><i class="fa-solid fa-table-cells-large"></i></span><div><span class="section-kicker">CONTEXTO DE EVALUACIÓN</span><strong>Prepara tu grilla</strong></div><span class="context-step">01 / 03</span></div>
            <div class="grade-selectors">
                <label class="form-field"><span><b>01</b> Período de evaluación</span><select class="form-select" data-grade-period><option value="">Selecciona período</option>@foreach($periods as $period)<option value="{{ $period->id }}" data-state="{{ $period->estado }}" @selected($period->estado === 'abierto')>{{ $period->nombre }} · {{ \App\Support\SchoolLabels::value($period->estado) }}</option>@endforeach</select></label>
                <label class="form-field"><span><b>02</b> Sección</span><select class="form-select" data-grade-section><option value="">Selecciona sección</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-level="{{ $section->grado?->nivel?->nombre }}" data-grade="{{ $section->grado?->nombre }}">{{ $section->grado?->nivel?->nombre }} · {{ $section->grado?->nombre }} · {{ $section->nombre }}</option>@endforeach</select></label>
                <label class="form-field"><span><b>03</b> Área / asignación docente</span><select class="form-select" data-grade-assignment disabled><option value="">Primero selecciona una sección</option></select></label>
            </div>
            <button class="btn btn-primary app-primary-button grade-load-button" type="button" data-grade-load disabled><i class="fa-solid fa-arrow-right me-2"></i>Abrir grilla</button>
        </div>

        <div class="grade-matrix-panel" data-grade-panel hidden>
            <header class="grade-matrix-heading">
                <div><span class="section-kicker">GRILLA DE CALIFICACIONES</span><h2 data-matrix-title></h2><p data-matrix-subtitle></p></div>
                <div class="grade-matrix-heading-actions"><span class="matrix-state-badge" data-matrix-state></span><button type="button" class="btn btn-outline-secondary btn-sm" data-grade-refresh><i class="fa-solid fa-rotate me-1"></i>Actualizar</button></div>
            </header>
            <div class="matrix-alert" data-matrix-alert hidden></div>
            <div class="matrix-scale-legend" data-scale-legend></div>
            <div class="matrix-quickbar"><span><i class="fa-solid fa-paste"></i> Puedes pegar un bloque tabulado de Excel desde cualquier celda.</span><span data-matrix-count></span></div>
            <div class="grade-grid-container" data-grade-grid-container>
                <table class="grade-grid" data-grade-grid></table>
            </div>
            <footer class="grade-matrix-footer"><span><i class="fa-solid fa-circle-info"></i> Los cambios se consolidan por competencia al guardar.</span><button type="button" class="btn btn-primary app-primary-button" data-grade-save disabled><i class="fa-solid fa-cloud-arrow-up me-2"></i>Guardar calificaciones</button></footer>
        </div>

        <x-ui.empty-state title="Elige periodo, sección y curso" description="La grilla mostrará a estudiantes matriculados, criterios de evaluación y conclusiones por competencia." icon="fa-solid fa-table-cells-large" class="grade-empty-state" data-grade-empty />
    </section>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/ui-academic.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/evaluation/grades.js') }}" defer></script>
@endpush
