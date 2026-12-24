@extends('layouts.app')

@section('title', 'Currículo y cuadro de horas')

@section('content')
    @php
        $areaCount = $levels->sum(fn ($level) => $level->areas->count());
        $competencyCount = $levels->sum(fn ($level) => $level->areas->sum(fn ($area) => $area->competencias->count()));
        $meshByGrade = $meshes->groupBy('grado_id');
        $assignmentCount = $meshes->sum(fn ($mesh) => $mesh->asignaciones->count());
    @endphp
    <div class="academic-page ui-academic ui-curriculum-screen" data-academic-curriculum data-resource-base="{{ $resourceBase }}">
        <x-ui.page-header title="Currículo y cuadro de horas" :description="'Administra áreas, competencias y horas lectivas de '.($sede?->nombre ?? 'la sede activa').' para '.($anio_escolar?->anio ?? 'el año activo').'.'" eyebrow="Académica · Currículo nacional">
            <x-slot:actions><button class="btn btn-primary institutional-primary-button" type="button" data-assignment-create><i class="fa-solid fa-plus"></i><span>Asignar docente</span></button></x-slot:actions>
        </x-ui.page-header>

        <section class="ui-academic-stat-grid" aria-label="Resumen curricular">
            <x-ui.stat-card label="Áreas curriculares" :value="$areaCount" icon="fa-solid fa-book-open" :value-attributes="['data-stat' => 'area']" />
            <x-ui.stat-card label="Competencias base" :value="$competencyCount" icon="fa-solid fa-bullseye" :value-attributes="['data-stat' => 'competency']" />
            <x-ui.stat-card label="Cursos en malla" :value="$meshes->count()" icon="fa-regular fa-clock" :value-attributes="['data-stat' => 'mesh']" />
            <x-ui.stat-card label="Docentes asignados" :value="$assignmentCount" icon="fa-solid fa-chalkboard-user" :value-attributes="['data-stat' => 'assignment']" />
        </section>

        <section class="academic-level-workspace academic-curriculum-workspace">
            <nav class="academic-level-tabs" role="tablist" aria-label="Nivel para administrar currículo">
                @forelse($levels as $level)
                    <button type="button" class="academic-level-tab {{ $loop->first ? 'is-active' : '' }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}" data-curriculum-tab="{{ $level->id }}">
                        <span class="academic-tab-index">0{{ $loop->iteration }}</span><span>{{ $level->nombre }}</span><small>{{ $level->areas->count() }} áreas</small>
                    </button>
                @empty
                    <div class="academic-tab-empty"><i class="fa-regular fa-compass"></i><span>Primero configura un nivel educativo en Estructura.</span></div>
                @endforelse
            </nav>

            <div class="academic-level-panels">
                @foreach($levels as $level)
                    <article class="institutional-card academic-level-panel academic-curriculum-panel {{ $loop->first ? 'is-active' : '' }}" role="tabpanel" data-curriculum-panel="{{ $level->id }}">
                        <section class="academic-catalog-section">
                            <div class="academic-subsection-heading">
                                <div><span class="section-kicker">CATÁLOGO DEL NIVEL</span><h3>Áreas y competencias</h3><p>Las competencias base sirven como referencia curricular para la evaluación.</p></div>
                                <button class="btn btn-sm btn-outline-primary" type="button" data-area-create="{{ $level->id }}"><i class="fa-solid fa-plus"></i> Agregar área</button>
                            </div>
                            <div class="academic-area-grid" data-area-list="{{ $level->id }}">
                                @forelse($level->areas as $area)
                                    <article class="academic-area-card" data-area-card="{{ $area->id }}" data-level-id="{{ $level->id }}">
                                        <header><span class="academic-area-icon"><i class="fa-solid fa-book"></i></span><div class="academic-area-title"><span class="table-code">{{ $area->codigo_siagie }}</span><h4>{{ $area->nombre }}</h4><small>{{ $area->abreviatura }} · {{ $area->competencias->count() }} competencias</small></div>
                                            <div class="table-row-actions"><button class="table-action-button" type="button" data-area-edit="{{ $area->id }}" title="Editar área" aria-label="Editar {{ $area->nombre }}"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-area-delete="{{ $area->id }}" data-area-name="{{ $area->nombre }}" title="Eliminar área" aria-label="Eliminar {{ $area->nombre }}"><i class="fa-regular fa-trash-can"></i></button></div>
                                        </header>
                                        <div class="academic-competency-list" data-competency-list="{{ $area->id }}">
                                            @forelse($area->competencias as $competency)
                                                <div class="academic-competency-item" data-competency-id="{{ $competency->id }}"><span class="academic-competency-order">{{ str_pad((string) $competency->orden, 2, '0', STR_PAD_LEFT) }}</span><span>{{ $competency->nombre }}</span><div class="table-row-actions"><button class="table-action-button" type="button" data-competency-edit="{{ $competency->id }}" title="Editar competencia" aria-label="Editar competencia"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-competency-delete="{{ $competency->id }}" data-competency-name="{{ $competency->nombre }}" title="Eliminar competencia" aria-label="Eliminar competencia"><i class="fa-regular fa-trash-can"></i></button></div></div>
                                            @empty
                                                <p class="academic-empty-inline" data-no-competencies><i class="fa-regular fa-lightbulb"></i><span>Aún no hay competencias cargadas.</span></p>
                                            @endforelse
                                        </div>
                                        <button class="academic-add-competency" type="button" data-competency-create="{{ $area->id }}"><i class="fa-solid fa-plus"></i> Agregar competencia</button>
                                    </article>
                                @empty
                                    <div class="academic-empty-inline"><i class="fa-regular fa-folder-open"></i><span>Este nivel aún no tiene áreas curriculares.</span></div>
                                @endforelse
                            </div>
                        </section>

                        <section class="academic-catalog-section academic-mesh-section">
                            <div class="academic-subsection-heading">
                                <div><span class="section-kicker">PLANIFICACIÓN  {{ $anio_escolar?->anio }}</span><h3>Malla y asignación docente</h3><p>Las horas y ponderaciones se configuran por grado y área curricular.</p></div>
                                <button class="btn btn-sm btn-primary" type="button" data-mesh-create="{{ $level->id }}"><i class="fa-solid fa-plus"></i> Agregar curso</button>
                            </div>
                            <x-ui.table-shell density="compact" class="academic-inner-table-shell">
                            <div class="table-responsive institutional-table-wrap academic-inner-table-wrap">
                                <table class="table align-middle institutional-table academic-mesh-table">
                                    <thead><tr><th>Grado</th><th>Área</th><th>Horas / semana</th><th>Peso</th><th>Promedio</th><th class="text-end">Acciones</th></tr></thead>
                                    <tbody data-mesh-body="{{ $level->id }}">
                                        @foreach($meshes->whereIn('grado_id', $level->grados->pluck('id')) as $mesh)
                                            <tr data-mesh-row="{{ $mesh->id }}" data-level-id="{{ $level->id }}" data-grade-id="{{ $mesh->grado_id }}">
                                                <td><span class="table-primary-copy">{{ $mesh->grado->nombre }}</span></td><td><span class="academic-level-pill">{{ $mesh->area->nombre }}</span></td>
                                                <td><span class="academic-hours-value">{{ $mesh->horas_semanales }} h</span></td><td>{{ number_format((float) $mesh->peso_area, 2) }}%</td>
                                                <td><span class="badge {{ $mesh->se_promedia ? 'text-bg-success-subtle' : 'text-bg-secondary-subtle' }}">{{ $mesh->se_promedia ? 'Sí' : 'No' }}</span></td>
                                                <td class="text-end"><div class="table-row-actions justify-content-end"><button class="table-action-button" type="button" data-mesh-edit="{{ $mesh->id }}" title="Editar curso"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-mesh-delete="{{ $mesh->id }}" data-mesh-name="{{ $mesh->grado->nombre }} · {{ $mesh->area->nombre }}" title="Retirar curso"><i class="fa-regular fa-trash-can"></i></button></div></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            </x-ui.table-shell>
                        </section>

                        <section class="academic-catalog-section academic-assignment-section">
                            <div class="academic-subsection-heading"><div><span class="section-kicker">CUADRO DE HORAS</span><h3>Docentes asignados</h3><p>Los cursos asignados deben corresponder al grado de la sección.</p></div></div>
                            <x-ui.table-shell density="compact" class="academic-inner-table-shell">
                            <div class="table-responsive institutional-table-wrap academic-inner-table-wrap">
                                <table class="table align-middle institutional-table academic-assignment-table">
                                    <thead><tr><th>Sección</th><th>Grado / área</th><th>Docente</th><th>Vigencia</th><th>Rol</th><th class="text-end">Acciones</th></tr></thead>
                                    <tbody data-assignment-body="{{ $level->id }}">
                                        @foreach($meshes->whereIn('grado_id', $level->grados->pluck('id')) as $mesh)
                                            @foreach($mesh->asignaciones as $assignment)
                                                <tr data-assignment-row="{{ $assignment->id }}" data-level-id="{{ $level->id }}" data-section-id="{{ $assignment->seccion_id }}" data-mesh-id="{{ $assignment->malla_curricular_id }}">
                                                    <td><span class="table-primary-copy">{{ $assignment->seccion->nombre ?? '—' }}</span></td><td>{{ $mesh->grado->nombre }} · {{ $mesh->area->nombre }}</td>
                                                    <td>{{ $assignment->docente->user->name ?? 'Docente' }}</td><td>{{ $assignment->fecha_inicio?->format('d/m/Y') }}{{ $assignment->fecha_fin ? ' – '.$assignment->fecha_fin->format('d/m/Y') : ' – vigente' }}</td>
                                                    <td><x-ui.badge variant="{{ $assignment->es_titular ? 'info' : 'neutral' }}" class="academic-assignment-role">{{ $assignment->es_titular ? 'Titular' : 'Apoyo' }}</x-ui.badge></td>
                                                    <td class="text-end"><div class="table-row-actions justify-content-end"><button class="table-action-button" type="button" data-assignment-edit="{{ $assignment->id }}" title="Editar asignación"><i class="fa-regular fa-pen-to-square"></i></button><button class="table-action-button action-danger" type="button" data-assignment-delete="{{ $assignment->id }}" data-assignment-name="{{ $mesh->grado->nombre }} · {{ $mesh->area->nombre }}" title="Retirar asignación"><i class="fa-regular fa-trash-can"></i></button></div></td>
                                                </tr>
                                            @endforeach
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            </x-ui.table-shell>
                        </section>
                    </article>
                @endforeach
            </div>
        </section>
    </div>

    <div class="modal fade" id="areaModal" tabindex="-1" aria-labelledby="areaModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CATÁLOGO CURRICULAR</span><h2 class="modal-title" id="areaModalTitle">Agregar área</h2><p>Usa códigos referenciales del catálogo institucional o SIAGIE vigente.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-area-form novalidate>@csrf<div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="area_level">Nivel <span class="required-mark">*</span></label><select class="form-select" id="area_level" name="nivel_id" required data-error-for="nivel_id">@foreach($levels as $level)<option value="{{ $level->id }}">{{ $level->nombre }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-md-8"><label class="form-label" for="area_name">Área curricular <span class="required-mark">*</span></label><input class="form-control" id="area_name" name="nombre" maxlength="150" required data-error-for="nombre"><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="area_abbr">Abreviatura <span class="required-mark">*</span></label><input class="form-control" id="area_abbr" name="abreviatura" maxlength="10" required data-error-for="abreviatura"><div class="invalid-feedback"></div></div>
            <div class="col-md-6"><label class="form-label" for="area_code">Código referencial <span class="required-mark">*</span></label><input class="form-control" id="area_code" name="codigo_siagie" maxlength="15" required data-error-for="codigo_siagie"><div class="invalid-feedback"></div></div>
            <div class="col-md-3"><label class="form-label" for="area_order">Orden en libreta <span class="required-mark">*</span></label><input class="form-control" id="area_order" name="orden_libreta" type="number" min="1" max="255" required data-error-for="orden_libreta"><div class="invalid-feedback"></div></div>
            <div class="col-md-3"><label class="form-check form-switch academic-active-switch mt-4"><input class="form-check-input" type="checkbox" name="es_oficial_minedu" value="1" checked><span class="form-check-label">Área oficial</span></label><div class="invalid-feedback"></div></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar área</span></button></div></form>
    </div></div></div>

    <div class="modal fade" id="competencyModal" tabindex="-1" aria-labelledby="competencyModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">APRENDIZAJES DEL CNEB</span><h2 class="modal-title" id="competencyModalTitle">Agregar competencia</h2><p>Registra una competencia base para el área curricular.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-competency-form novalidate>@csrf<div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label" for="competency_area">Área curricular <span class="required-mark">*</span></label><select class="form-select" id="competency_area" name="area_id" required data-error-for="area_id">@foreach($levels as $level)@foreach($level->areas as $area)<option value="{{ $area->id }}" data-level-id="{{ $level->id }}">{{ $level->nombre }} · {{ $area->nombre }}</option>@endforeach @endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-md-6"><label class="form-label" for="competency_code">Código SIAGIE <span class="text-muted fw-normal">opcional</span></label><input class="form-control" id="competency_code" name="codigo_siagie" maxlength="15" data-error-for="codigo_siagie"><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-label" for="competency_name">Competencia <span class="required-mark">*</span></label><textarea class="form-control" id="competency_name" name="nombre" rows="2" required data-error-for="nombre"></textarea><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-label" for="competency_description">Descripción complementaria</label><textarea class="form-control" id="competency_description" name="descripcion" rows="2" data-error-for="descripcion"></textarea><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="competency_order">Orden <span class="required-mark">*</span></label><input class="form-control" id="competency_order" name="orden" type="number" min="1" max="255" value="1" required data-error-for="orden"><div class="invalid-feedback"></div></div>
            <div class="col-md-8"><label class="form-check form-switch academic-active-switch mt-4"><input class="form-check-input" type="checkbox" name="activo" value="1" checked><span class="form-check-label">Competencia activa</span></label></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar competencia</span></button></div></form>
    </div></div></div>

    <div class="modal fade" id="meshModal" tabindex="-1" aria-labelledby="meshModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">MALLA DEL AÑO ACTIVO</span><h2 class="modal-title" id="meshModalTitle">Agregar curso</h2><p>Configura carga horaria y ponderación para un grado.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-mesh-form novalidate>@csrf<div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="mesh_grade">Grado <span class="required-mark">*</span></label><select class="form-select" id="mesh_grade" name="grado_id" required data-error-for="grado_id">@foreach($levels as $level)@foreach($level->grados as $grade)<option value="{{ $grade->id }}" data-level-id="{{ $level->id }}">{{ $level->nombre }} · {{ $grade->nombre }}</option>@endforeach @endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-label" for="mesh_area">Área <span class="required-mark">*</span></label><select class="form-select" id="mesh_area" name="area_id" required data-error-for="area_id">@foreach($levels as $level)@foreach($level->areas as $area)<option value="{{ $area->id }}" data-level-id="{{ $level->id }}">{{ $level->nombre }} · {{ $area->nombre }}</option>@endforeach @endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="mesh_hours">Horas por semana <span class="required-mark">*</span></label><input class="form-control" id="mesh_hours" name="horas_semanales" type="number" min="1" max="60" value="4" required data-error-for="horas_semanales"><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="mesh_weight">Peso (%) <span class="required-mark">*</span></label><input class="form-control" id="mesh_weight" name="peso_area" type="number" min="0" max="100" step="0.01" value="100" required data-error-for="peso_area"><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-check form-switch academic-active-switch mt-4"><input class="form-check-input" type="checkbox" name="se_promedia" value="1" checked><span class="form-check-label">Se promedia</span></label></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar curso</span></button></div></form>
    </div></div></div>

    <div class="modal fade" id="assignmentModal" tabindex="-1" aria-labelledby="assignmentModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content institutional-modal">
        <div class="modal-header institutional-modal-header"><div><span class="section-kicker">CUADRO DE HORAS</span><h2 class="modal-title" id="assignmentModalTitle">Asignar docente</h2><p>El grado del curso debe coincidir con el grado de la sección.</p></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
        <form data-assignment-form novalidate>@csrf<div class="modal-body institutional-modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="assignment_section">Sección <span class="required-mark">*</span></label><select class="form-select" id="assignment_section" name="seccion_id" required data-error-for="seccion_id"><option value="">Selecciona sección</option>@foreach($sections as $section)<option value="{{ $section->id }}" data-grade-id="{{ $section->grado_id }}">{{ $section->grado->nivel->nombre }} · {{ $section->grado->nombre }} · {{ $section->nombre }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-label" for="assignment_mesh">Curso de la malla <span class="required-mark">*</span></label><select class="form-select" id="assignment_mesh" name="malla_curricular_id" required data-error-for="malla_curricular_id"><option value="">Selecciona curso</option>@foreach($meshes as $mesh)<option value="{{ $mesh->id }}" data-grade-id="{{ $mesh->grado_id }}">{{ $mesh->grado->nombre }} · {{ $mesh->area->nombre }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-12"><label class="form-label" for="assignment_teacher">Docente <span class="required-mark">*</span></label><select class="form-select" id="assignment_teacher" name="docente_id" required data-error-for="docente_id"><option value="">Selecciona docente</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->user?->name ?? $teacher->codigo_empleado }} · {{ $teacher->cargo }}</option>@endforeach</select><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="assignment_start">Desde <span class="required-mark">*</span></label><input class="form-control" id="assignment_start" type="date" name="fecha_inicio" value="{{ $anio_escolar?->fecha_inicio?->format('Y-m-d') }}" required data-error-for="fecha_inicio"><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-label" for="assignment_end">Hasta</label><input class="form-control" id="assignment_end" type="date" name="fecha_fin" data-error-for="fecha_fin"><div class="invalid-feedback"></div></div>
            <div class="col-md-4"><label class="form-check form-switch academic-active-switch mt-4"><input class="form-check-input" type="checkbox" name="es_titular" value="1" checked><span class="form-check-label">Docente titular</span></label></div>
        </div></div><div class="modal-footer institutional-modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary institutional-save-button" type="submit" data-submit><i class="fa-solid fa-check"></i><span>Guardar asignación</span></button></div></form>
    </div></div></div>
@endsection

@push('scripts')
    <script src="{{ asset('vendor/jquery/3.7.1/jquery.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net/2.3.8/js/dataTables.min.js') }}" defer></script>
    <script src="{{ asset('vendor/datatables.net-bs5/2.3.8/js/dataTables.bootstrap5.min.js') }}" defer></script>
    <script src="{{ asset('js/academic/curriculum.js') }}" defer></script>
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('vendor/datatables.net-bs5/2.3.8/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/ui-academic.css') }}">
@endpush
