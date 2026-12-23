@extends('layouts.app')

@section('title', 'Años escolares')

@section('content')
    <div class="institutional-page-header">
        <div>
            <div class="eyebrow"><span class="eyebrow-line"></span> INSTITUCIONAL <span class="eyebrow-dot">·</span> CALENDARIO ACADÉMICO</div>
            <h1>Años escolares</h1>
            <p class="heading-subtitle">Organiza los ciclos lectivos y controla la apertura de captura de notas.</p>
        </div>
        <button class="btn btn-primary institutional-primary-button" type="button" data-year-create><i class="fa-solid fa-plus"></i><span>Nuevo año escolar</span></button>
    </div>

    @php
        $yearActivo = $aniosEscolares->firstWhere('estado', 'activo');
        $yearsPlanning = $aniosEscolares->where('estado', 'planificacion')->count();
        $yearsClosed = $aniosEscolares->where('estado', 'cerrado')->count();
    @endphp
    <section class="institutional-stat-grid" aria-label="Resumen de calendario escolar">
        <article class="institutional-stat-card"><span class="stat-card-icon tone-indigo"><i class="fa-regular fa-calendar"></i></span><div><small>AÑOS REGISTRADOS</small><strong data-year-count>{{ $aniosEscolares->count() }}</strong></div></article>
        <article class="institutional-stat-card"><span class="stat-card-icon tone-emerald"><i class="fa-solid fa-circle-play"></i></span><div><small>AÑO ACTIVO</small><strong class="stat-text-value" data-active-year>{{ $yearActivo?->anio ?? 'Sin activar' }}</strong></div></article>
        <article class="institutional-stat-card"><span class="stat-card-icon tone-amber"><i class="fa-solid fa-hourglass-half"></i></span><div><small>EN PLANIFICACIÓN</small><strong data-planning-count>{{ $yearsPlanning }}</strong></div></article>
        <article class="institutional-stat-card"><span class="stat-card-icon tone-slate"><i class="fa-solid fa-lock"></i></span><div><small>CERRADOS</small><strong data-closed-count>{{ $yearsClosed }}</strong></div></article>
    </section>

    <section class="institutional-card data-table-card">
        <div class="institutional-card-heading table-card-heading">
            <span class="institutional-card-icon"><i class="fa-regular fa-calendar-check"></i></span>
            <div><h2>Calendario escolar de la institución</h2><p>Solo puede mantenerse un año activo; cierra el ciclo vigente antes de activar el siguiente.</p></div>
        </div>
        <div class="table-responsive institutional-table-wrap">
            <table class="table align-middle institutional-table" id="schoolYearsTable" data-resource-base="{{ url('/institucional/anios-escolares') }}">
                <thead><tr><th>Año</th><th>Vigencia</th><th>Períodos</th><th>Captura extemporánea</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                <tbody>
                    @foreach($aniosEscolares as $year)
                        <tr data-year-start="{{ $year->fecha_inicio->toDateString() }}" data-year-end="{{ $year->fecha_fin->toDateString() }}" data-year-state="{{ $year->estado }}">
                            <td><div class="table-primary-copy">{{ $year->nombre }}</div><div class="table-secondary-copy">Ciclo {{ $year->anio }}</div></td>
                            <td data-order="{{ $year->fecha_inicio->toDateString() }}">{{ $year->fecha_inicio->format('d/m/Y') }} <span class="date-range-separator">—</span> {{ $year->fecha_fin->format('d/m/Y') }}</td>
                            <td><span class="table-count"><i class="fa-regular fa-calendar"></i>{{ $year->periodos_count }} {{ $year->periodos_count === 1 ? 'período' : 'períodos' }}</span></td>
                            <td><span class="badge {{ $year->permitir_notas_extemporaneas ? 'text-bg-warning-subtle' : 'text-bg-secondary-subtle' }}">{{ $year->permitir_notas_extemporaneas ? 'Permitida' : 'No permitida' }}</span></td>
                            <td><span class="badge year-state-badge {{ $year->estado === 'activo' ? 'text-bg-success-subtle' : ($year->estado === 'cerrado' ? 'text-bg-secondary-subtle' : 'text-bg-primary-subtle') }}">{{ ucfirst($year->estado) }}</span></td>
                            <td class="text-end"><div class="table-row-actions year-row-actions">
                                <button class="table-action-button" type="button" data-year-periods="{{ $year->id }}" data-year-name="{{ $year->nombre }}" aria-label="Gestionar períodos de {{ $year->nombre }}" title="Gestionar períodos"><i class="fa-regular fa-calendar-days"></i></button>
                                <button class="table-action-button" type="button" data-year-edit="{{ $year->id }}" @disabled($year->estado === 'cerrado') aria-label="Editar {{ $year->nombre }}" title="{{ $year->estado === 'cerrado' ? 'El año escolar está cerrado y no se puede editar' : 'Editar año escolar' }}"><i class="fa-regular fa-pen-to-square"></i></button>
                                @if($year->estado === 'planificacion')<button class="table-action-button action-success" type="button" data-year-activate="{{ $year->id }}" data-year-name="{{ $year->nombre }}" aria-label="Activar {{ $year->nombre }}" title="Activar"><i class="fa-solid fa-play"></i></button>@endif
                                @if($year->estado !== 'cerrado')<button class="table-action-button action-danger" type="button" data-year-close="{{ $year->id }}" data-year-name="{{ $year->nombre }}" aria-label="Cerrar {{ $year->nombre }}" title="Cerrar año escolar"><i class="fa-solid fa-lock"></i></button>@endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <div class="modal fade" id="schoolYearModal" tabindex="-1" aria-labelledby="schoolYearModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content institutional-modal">
            <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CICLO LECTIVO</span><h2 class="modal-title" id="schoolYearModalTitle">Nuevo año escolar</h2><p>Define el rango del año. Los nuevos ciclos comienzan en planificación.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-year-form data-resource-base="{{ url('/institucional/anios-escolares') }}" novalidate>
                @csrf
                <div class="modal-body institutional-modal-body"><div class="row g-3">
                    <div class="col-12 col-md-3"><label class="form-label" for="year_number">Año calendario <span class="required-mark">*</span></label><input class="form-control" id="year_number" name="anio" type="number" min="2000" max="2100" required data-error-for="anio"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-9"><label class="form-label" for="year_name">Nombre del ciclo <span class="required-mark">*</span></label><input class="form-control" id="year_name" name="nombre" maxlength="100" placeholder="Año Escolar 2027" required data-error-for="nombre"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="year_start">Fecha de inicio <span class="required-mark">*</span></label><input class="form-control" id="year_start" name="fecha_inicio" type="date" required data-error-for="fecha_inicio"><div class="invalid-feedback"></div></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="year_end">Fecha de fin <span class="required-mark">*</span></label><input class="form-control" id="year_end" name="fecha_fin" type="date" required data-error-for="fecha_fin"><div class="invalid-feedback"></div></div>
                    <div class="col-12"><div class="institutional-toggle-row"><label class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" name="permitir_notas_extemporaneas" value="1" data-year-overtime><span class="form-check-label">Permitir notas extemporáneas</span></label><small>Los cambios tardíos deben quedar bajo autorización y auditoría.</small></div><input type="hidden" name="permitir_notas_extemporaneas" value="0" data-overtime-hidden></div>
                </div></div>
                <div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit-label="Guardar año"><i class="fa-solid fa-check"></i><span>Guardar año</span></button></div>
            </form>
        </div></div>
    </div>

    <div class="modal fade" id="periodsModal" tabindex="-1" aria-labelledby="periodsModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-xl"><div class="modal-content institutional-modal periods-modal-content">
            <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CAPTURA DE NOTAS</span><h2 class="modal-title" id="periodsModalTitle">Períodos de evaluación</h2><p data-periods-description>Define bimestres, trimestres o períodos personalizados.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <div class="modal-body institutional-modal-body">
                <div data-period-overview>
                    <div class="period-toolbar">
                        <div class="period-generator"><label class="form-label" for="period_type_generate">Generar automáticamente</label><div class="input-group"><select class="form-select" id="period_type_generate"><option value="bimestre">4 bimestres</option><option value="trimestre">3 trimestres</option><option value="semestre">2 semestres</option></select><button class="btn btn-outline-primary" type="button" data-period-generate><i class="fa-solid fa-wand-magic-sparkles"></i><span>Generar</span></button></div><small class="form-text text-secondary" data-period-generator-note></small></div>
                        <button class="btn btn-primary institutional-primary-button" type="button" data-period-create><i class="fa-solid fa-plus"></i><span>Agregar período</span></button>
                    </div>
                    <div class="table-responsive institutional-table-wrap periods-table-wrap"><table class="table align-middle institutional-table periods-table"><thead><tr><th>Período</th><th>Tipo</th><th>Fechas</th><th>Cierre de notas</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead><tbody data-periods-body><tr><td colspan="6" class="table-loading-cell"><i class="fa-solid fa-spinner fa-spin"></i> Cargando períodos...</td></tr></tbody></table></div>
                </div>
                <div class="period-form-view" data-period-form-view hidden>
                    <button class="btn btn-sm btn-light period-back-button" type="button" data-period-back><i class="fa-solid fa-arrow-left"></i> Volver a períodos</button>
                    <form data-period-form novalidate><div class="row g-3">
                        <div class="col-12 col-md-4"><label class="form-label" for="period_type">Tipo de período <span class="required-mark">*</span></label><select class="form-select" id="period_type" name="tipo_periodo" data-error-for="tipo_periodo"><option value="bimestre">Bimestre</option><option value="trimestre">Trimestre</option><option value="semestre">Semestre</option></select><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-5"><label class="form-label" for="period_name">Nombre <span class="required-mark">*</span></label><input class="form-control" id="period_name" name="nombre" maxlength="80" placeholder="I Bimestre" required data-error-for="nombre"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-3"><label class="form-label" for="period_order">Orden <span class="required-mark">*</span></label><input class="form-control" id="period_order" name="numero_orden" type="number" min="1" max="12" required data-error-for="numero_orden"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-6"><label class="form-label" for="period_start">Fecha de inicio <span class="required-mark">*</span></label><input class="form-control" id="period_start" name="fecha_inicio" type="date" required data-error-for="fecha_inicio"><div class="invalid-feedback"></div></div>
                        <div class="col-12 col-md-6"><label class="form-label" for="period_end">Fecha de fin <span class="required-mark">*</span></label><input class="form-control" id="period_end" name="fecha_fin" type="date" required data-error-for="fecha_fin"><div class="invalid-feedback"></div></div>
                    </div><div class="period-form-actions"><button class="btn btn-light" type="button" data-period-back>Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit-label="Guardar período"><i class="fa-solid fa-check"></i><span>Guardar período</span></button></div></form>
                </div>
            </div>
        </div></div>
    </div>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}" defer></script>
    <script src="{{ asset('js/institutional/anios-escolares.js') }}" defer></script>
@endpush
