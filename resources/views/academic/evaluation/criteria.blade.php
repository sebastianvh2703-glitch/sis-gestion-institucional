@extends('layouts.app')

@section('title', 'Escalas y criterios')

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@section('content')
    <div class="ui-academic ui-criteria-screen">
    <x-ui.page-header title="Escalas & criterios" description="Configura evidencias y ponderaciones por competencia para cada periodo escolar." eyebrow="Académica · Evaluación EBR">
        <x-slot:actions><button class="btn btn-primary app-primary-button" type="button" data-criterion-create><i class="fa-solid fa-plus me-2"></i>Nuevo criterio</button></x-slot:actions>
    </x-ui.page-header>

    <section class="scale-band">
        <div class="scale-band-heading"><span class="scale-band-icon"><i class="fa-solid fa-graduation-cap"></i></span><div><span class="section-kicker">ESCALA INSTITUCIONAL DEMO</span><h2>Logro de competencias EBR</h2><p>Equivalencias internas para consolidar calificaciones literales y mixtas.</p></div></div>
        <div class="scale-grade-list">
            @foreach($scales->whereNull('nivel_id') as $scale)
                <div class="scale-grade" style="--scale-color: {{ $scale->color_hex }}"><strong>{{ $scale->codigo }}</strong><span>{{ $scale->etiqueta }}</span><small>{{ number_format((float) $scale->valor_numerico_min, 0) }}–{{ number_format((float) $scale->valor_numerico_max, 0) }} · eq. {{ number_format((float) $scale->valor_equivalente, 0) }}</small></div>
            @endforeach
        </div>
    </section>

    <section class="ui-academic-stat-grid" aria-label="Resumen de evaluación">
        <x-ui.stat-card label="Criterios activos" :value="number_format($criteria->count())" icon="fa-solid fa-list-check" />
        <x-ui.stat-card label="Cursos en malla" :value="number_format($meshes->count())" icon="fa-solid fa-layer-group" />
        <x-ui.stat-card label="Periodos" :value="number_format($periods->count())" icon="fa-solid fa-calendar-days" />
        <x-ui.stat-card label="Sede · año activo" :value="($sede?->nombre ?? 'Sin sede').' · '.($anio_escolar?->anio ?? '—')" icon="fa-solid fa-location-dot" />
    </section>

    <section class="records-panel">
        <div class="records-toolbar criteria-toolbar">
            <div><span class="section-kicker">DISEÑO DE EVALUACIÓN</span><h2>Banco de criterios y evidencias</h2></div>
            <div class="criteria-filters">
                <label><span>Nivel</span><select class="form-select" data-criteria-filter="level"><option value="">Todos</option>@foreach($meshes->pluck('grado.nivel.nombre')->unique()->filter() as $level)<option>{{ $level }}</option>@endforeach</select></label>
                <label><span>Grado</span><select class="form-select" data-criteria-filter="grade"><option value="">Todos</option>@foreach($meshes->pluck('grado')->unique('id') as $grade)<option value="{{ $grade->id }}">{{ $grade->nombre }}</option>@endforeach</select></label>
                <label><span>Área</span><select class="form-select" data-criteria-filter="area"><option value="">Todas</option>@foreach($meshes->pluck('area.nombre')->unique()->filter() as $area)<option>{{ $area }}</option>@endforeach</select></label>
                <label><span>Competencia</span><select class="form-select" data-criteria-filter="competency"><option value="">Todas</option>@foreach($criteria->pluck('competencia.nombre')->unique()->filter() as $competency)<option>{{ $competency }}</option>@endforeach</select></label>
                <label><span>Periodo</span><select class="form-select" data-criteria-filter="period"><option value="">Todos</option>@foreach($periods as $period)<option value="{{ $period->id }}">{{ $period->nombre }}</option>@endforeach</select></label>
            </div>
        </div>
        <x-ui.table-shell>
        <div class="table-responsive records-table-wrap">
            <table class="table records-table align-middle" id="criteriaTable">
                <thead><tr><th>Nivel / grado</th><th>Área</th><th>Competencia</th><th>Periodo</th><th>Criterio / evidencia</th><th>Tipo</th><th>Peso</th><th>Orden</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($criteria as $criterion)
                        <tr data-level="{{ $criterion->malla?->grado?->nivel?->nombre }}" data-grade="{{ $criterion->malla?->grado_id }}" data-area="{{ $criterion->malla?->area?->nombre }}" data-competency="{{ $criterion->competencia?->nombre }}" data-period="{{ $criterion->periodo_id }}">
                            <td><span class="cell-primary">{{ $criterion->malla?->grado?->nivel?->nombre }}</span><small class="cell-muted">{{ $criterion->malla?->grado?->nombre }}</small></td>
                            <td><span class="area-chip"><i class="fa-solid fa-book-open"></i>{{ $criterion->malla?->area?->nombre }}</span></td>
                            <td><span class="cell-primary competency-cell">{{ $criterion->competencia?->nombre }}</span></td>
                            <td><span class="period-chip">{{ $criterion->periodo?->nombre }}</span></td>
                            <td><span class="cell-primary">{{ $criterion->nombre }}</span></td>
                            <td><x-ui.badge variant="neutral">{{ \App\Support\SchoolLabels::value($criterion->tipo_matriz) }}</x-ui.badge></td>
                            <td><span class="weight-cell tabular-nums">{{ number_format((float) $criterion->peso_porcentual, 2) }}%</span></td>
                            <td><span class="code-chip tabular-nums">{{ $criterion->orden }}</span></td>
                            <td><div class="row-actions"><button class="table-action" type="button" data-criterion-edit title="Editar criterio" data-endpoint="{{ $resourceBase }}/{{ $criterion->id }}" data-criterion="{{ json_encode(['malla_curricular_id' => $criterion->malla_curricular_id, 'competencia_id' => $criterion->competencia_id, 'periodo_id' => $criterion->periodo_id, 'tipo_matriz' => $criterion->tipo_matriz, 'nombre' => $criterion->nombre, 'peso_porcentual' => $criterion->peso_porcentual, 'orden' => $criterion->orden], JSON_HEX_APOS | JSON_HEX_QUOT) }}"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action action-danger" type="button" data-criterion-delete title="Eliminar criterio" data-endpoint="{{ $resourceBase }}/{{ $criterion->id }}" data-name="{{ $criterion->nombre }}"><i class="fa-regular fa-trash-can"></i></button></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        </x-ui.table-shell>
    </section>

    <div class="modal fade" id="criterionModal" tabindex="-1" aria-labelledby="criterionModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content record-modal">
        <div class="modal-header record-modal-header"><div><span class="section-kicker">CONFIGURACIÓN CURRICULAR</span><h2 class="modal-title" id="criterionModalTitle">Nuevo criterio</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-criterion-form data-resource-base="{{ $resourceBase }}" novalidate><div class="modal-body"><div class="form-grid form-grid-2">
            <label class="form-field form-field-wide"><span>Grado · área de la malla *</span><select class="form-select" name="malla_curricular_id"><option value="">Selecciona un curso en la malla 2026</option>@foreach($meshes as $mesh)<option value="{{ $mesh->id }}" data-area-id="{{ $mesh->area_id }}" data-label-level="{{ $mesh->grado?->nivel?->nombre }}">{{ $mesh->grado?->nivel?->nombre }} · {{ $mesh->grado?->nombre }} · {{ $mesh->area?->nombre }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Competencia *</span><select class="form-select" name="competencia_id"><option value="">Selecciona competencia</option>@foreach($meshes->pluck('area.competencias')->flatten()->unique('id') as $competency)<option value="{{ $competency->id }}" data-area-id="{{ $competency->area_id }}">{{ $competency->nombre }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Periodo *</span><select class="form-select" name="periodo_id"><option value="">Selecciona periodo</option>@foreach($periods as $period)<option value="{{ $period->id }}">{{ $period->nombre }} · {{ ucfirst($period->estado) }}</option>@endforeach</select><span class="invalid-feedback"></span></label>
            <label class="form-field form-field-wide"><span>Nombre de la evidencia *</span><input class="form-control" name="nombre" maxlength="255" placeholder="Ej. Resuelve situaciones de cantidad"><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Tipo de matriz *</span><select class="form-select" name="tipo_matriz"><option value="academico">Académico</option><option value="conducta">Conducta</option><option value="tutoria">Tutoría</option><option value="padres">Familias</option></select><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Peso porcentual *</span><div class="input-group"><input class="form-control" name="peso_porcentual" type="number" min="0.01" max="100" step="0.01"><span class="input-group-text">%</span></div><small class="form-hint" data-weight-hint>La suma por competencia, periodo y tipo no puede pasar de 100%.</small><span class="invalid-feedback"></span></label>
            <label class="form-field"><span>Orden *</span><input class="form-control" name="orden" type="number" min="1" max="255" value="1"><span class="invalid-feedback"></span></label>
        </div></div><div class="modal-footer record-modal-footer"><span class="modal-footnote"><i class="fa-solid fa-scale-balanced"></i> La ponderación se valida de forma transaccional.</span><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary app-primary-button" data-criterion-submit><i class="fa-solid fa-check me-2"></i>Guardar criterio</button></div></form>
    </div></div></div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-academic.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}"></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('js/evaluation/criteria.js') }}" defer></script>
@endpush
