@extends('layouts.app')

@section('title', 'Secciones y tutoría')

@section('content')
    <div class="academic-page" data-academic-sections data-resource-base="{{ $resourceBase }}">
        <header class="institutional-page-header academic-page-header">
            <div>
                <div class="eyebrow"><span class="eyebrow-line"></span> ACADÉMICA <span class="eyebrow-dot">·</span> ORGANIZACIÓN DE AULAS</div>
                <h1>Secciones y tutoría</h1>
                <p class="heading-subtitle">Organiza las aulas de <strong>{{ $sede?->nombre ?? 'la sede activa' }}</strong> para el año escolar <strong>{{ $anio_escolar?->anio ?? 'sin seleccionar' }}</strong>.</p>
            </div>
            <button class="btn btn-primary institutional-primary-button" type="button" data-section-create>
                <i class="fa-solid fa-plus"></i><span>Nueva sección</span>
            </button>
        </header>

        <section class="institutional-stat-grid academic-stat-grid" aria-label="Resumen de secciones">
            <article class="institutional-stat-card"><span class="stat-card-icon tone-indigo"><i class="fa-solid fa-door-open"></i></span><div><small>SECCIONES ACTIVAS</small><strong>{{ $sections->where('activo', true)->count() }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-emerald"><i class="fa-solid fa-user-tie"></i></span><div><small>TUTORES ASIGNADOS</small><strong>{{ $sections->whereNotNull('tutor_id')->count() }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-amber"><i class="fa-solid fa-users"></i></span><div><small>AFORO TOTAL</small><strong>{{ number_format($sections->where('activo', true)->sum('aforo_maximo')) }}</strong></div></article>
            <article class="institutional-stat-card"><span class="stat-card-icon tone-slate"><i class="fa-regular fa-calendar"></i></span><div><small>AÑO ESCOLAR</small><strong class="stat-text-value">{{ $anio_escolar?->anio ?? '—' }}</strong></div></article>
        </section>

        <section class="institutional-card data-table-card academic-table-card">
            <div class="table-card-heading academic-table-heading">
                <div><span class="section-kicker">AULAS DEL AÑO ACTIVO</span><h2>Distribución por grado</h2><p>El listado sigue automáticamente la sede y el año elegidos en la barra superior.</p></div>
                <span class="table-count"><i class="fa-solid fa-table-cells-large"></i> <span data-section-count>{{ $sections->count() }}</span> registros</span>
            </div>
            <div class="academic-filter-bar">
                <label><span>Nivel</span><select class="form-select form-select-sm" data-filter-level><option value="">Todos los niveles</option>@foreach($levels as $level)<option value="{{ $level->id }}">{{ $level->nombre }}</option>@endforeach</select></label>
                <label><span>Grado</span><select class="form-select form-select-sm" data-filter-grade><option value="">Todos los grados</option>@foreach($grades as $grade)<option value="{{ $grade->id }}" data-level-id="{{ $grade->nivel_id }}">{{ $grade->nombre }}</option>@endforeach</select></label>
                <label><span>Estado</span><select class="form-select form-select-sm" data-filter-state><option value="">Todos</option><option value="activo">Activas</option><option value="inactivo">Inactivas</option></select></label>
            </div>
            <div class="table-responsive institutional-table-wrap">
                <table class="table align-middle institutional-table" data-sections-table>
                    <thead><tr><th>Sección</th><th>Nivel</th><th>Grado</th><th>Tutor</th><th>Aforo</th><th>Turno / aula</th><th>Estado</th><th class="text-end">Acciones</th></tr></thead>
                    <tbody>
                        @forelse($sections as $section)
                            <tr data-section-id="{{ $section->id }}" data-level-id="{{ $section->grado->nivel_id }}" data-grade-id="{{ $section->grado_id }}" data-state="{{ $section->activo ? 'activo' : 'inactivo' }}">
                                <td><span class="table-primary-copy">{{ $section->nombre }}</span><small class="academic-row-subtitle">{{ $section->asignaciones->count() }} cursos asignados</small></td>
                                <td><span class="academic-level-pill">{{ $section->grado->nivel->nombre }}</span></td>
                                <td>{{ $section->grado->nombre }}</td>
                                <td>{{ $section->tutor?->user?->name ?? 'Sin tutor' }}</td>
                                <td><span class="academic-order-chip">{{ $section->aforo_maximo }}</span></td>
                                <td><span class="table-primary-copy">{{ $section->turno === 'manana' ? 'Mañana' : 'Tarde' }}</span><small class="academic-row-subtitle">{{ $section->aula_fisica ?: 'Aula por definir' }}</small></td>
                                <td><span class="badge {{ $section->activo ? 'text-bg-success-subtle' : 'text-bg-secondary-subtle' }}">{{ $section->activo ? 'Activa' : 'Inactiva' }}</span></td>
                                <td class="text-end"><div class="table-row-actions justify-content-end">
                                    @if($canExportSiagieNomina)<a class="table-action-button" href="{{ route('academic.siagie.nomina', ['seccion' => $section->id]) }}" title="Nómina SIAGIE" aria-label="Nómina SIAGIE de {{ $section->grado->nombre }} {{ $section->nombre }}"><i class="fa-solid fa-list-ol"></i></a>@endif
                                    @if($canExportSiagieActa)<a class="table-action-button" href="{{ route('academic.siagie.acta', ['seccion' => $section->id]) }}" title="Acta SIAGIE" aria-label="Acta SIAGIE de {{ $section->grado->nombre }} {{ $section->nombre }}"><i class="fa-solid fa-file-signature"></i></a>@endif
                                    <button class="table-action-button" type="button" data-section-edit="{{ $section->id }}" title="Editar sección" aria-label="Editar sección {{ $section->nombre }}"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-section-delete="{{ $section->id }}" data-section-name="{{ $section->grado->nombre }} {{ $section->nombre }}" title="Eliminar sección" aria-label="Eliminar sección {{ $section->nombre }}"><i class="fa-regular fa-trash-can"></i></button></div></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="table-empty-cell"><i class="fa-regular fa-folder-open"></i><strong>Aún no hay secciones para este año</strong><span>Crea la primera sección para comenzar a organizar las aulas.</span></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <div class="modal fade" id="sectionModal" tabindex="-1" aria-labelledby="sectionModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content institutional-modal">
            <div class="modal-header institutional-modal-header"><div><span class="section-kicker">ORGANIZACIÓN ACADÉMICA</span><h2 class="modal-title" id="sectionModalTitle">Nueva sección</h2><p>La sección queda vinculada a la sede y año activos.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
            <form data-section-form novalidate>@csrf
                <div class="modal-body institutional-modal-body"><div class="row g-3">
                    <div class="col-md-6"><label class="form-label" for="section_grade">Grado <span class="required-mark">*</span></label><select class="form-select" id="section_grade" name="grado_id" required data-error-for="grado_id"><option value="">Selecciona un grado</option>@foreach($grades as $grade)<option value="{{ $grade->id }}" data-level-id="{{ $grade->nivel_id }}">{{ $grade->nivel->nombre }} · {{ $grade->nombre }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
                    <div class="col-md-6"><label class="form-label" for="section_name">Nombre de sección <span class="required-mark">*</span></label><input class="form-control" id="section_name" name="nombre" maxlength="60" required placeholder="A, B, Abejas…" data-error-for="nombre"><div class="invalid-feedback"></div></div>
                    <div class="col-md-6"><label class="form-label" for="section_tutor">Tutor</label><select class="form-select" id="section_tutor" name="tutor_id" data-error-for="tutor_id"><option value="">Sin tutor asignado</option>@foreach($tutors as $tutor)<option value="{{ $tutor->id }}">{{ $tutor->user?->name ?? $tutor->codigo_empleado }} · {{ $tutor->cargo }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
                    <div class="col-md-3"><label class="form-label" for="section_capacity">Aforo máximo <span class="required-mark">*</span></label><input class="form-control" id="section_capacity" name="aforo_maximo" type="number" min="1" max="65535" value="30" required data-error-for="aforo_maximo"><div class="invalid-feedback"></div></div>
                    <div class="col-md-3"><label class="form-label" for="section_shift">Turno <span class="required-mark">*</span></label><select class="form-select" id="section_shift" name="turno" required data-error-for="turno"><option value="manana">Mañana</option><option value="tarde">Tarde</option></select><div class="invalid-feedback"></div></div>
                    <div class="col-md-6"><label class="form-label" for="section_room">Aula física</label><input class="form-control" id="section_room" name="aula_fisica" maxlength="80" placeholder="Ej. Aula 201"><div class="invalid-feedback"></div></div>
                    <div class="col-md-6"><label class="form-label" for="section_classroom">Google Classroom ID <span class="text-muted fw-normal">opcional</span></label><input class="form-control" id="section_classroom" name="google_classroom_id" maxlength="191" placeholder="ID del aula virtual"><div class="invalid-feedback"></div></div>
                    <div class="col-12"><label class="form-check form-switch academic-active-switch"><input class="form-check-input" type="checkbox" name="activo" value="1" checked><span class="form-check-label">Sección activa</span></label></div>
                </div></div>
                <div class="modal-footer institutional-modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar sección</span></button></div>
            </form>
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
    <script src="{{ asset('js/academic/sections.js') }}" defer></script>
@endpush
